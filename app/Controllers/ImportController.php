<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;
use App\Models\SchoolClass;
use App\Services\ClassImporter;
use App\Services\ClassListPdfParser;
use RuntimeException;
use Throwable;

final class ImportController
{
    private const MAX_FILES = 30;
    private const MAX_FILE_SIZE = 5 * 1024 * 1024;
    private const SESSION_KEY = 'import_preview';

    public function index(): void
    {
        View::render('imports/index', [
            'title' => 'Importar turmas · Íris',
            'error' => Session::pull('error'),
        ]);
    }

    public function upload(): void
    {
        $files = $this->normalizeFiles($_FILES['pdfs'] ?? null);

        if ($files === []) {
            Session::flash('error', 'Selecione pelo menos um arquivo PDF.');
            redirect('/imports');
        }

        if (count($files) > self::MAX_FILES) {
            Session::flash('error', 'Envie no máximo ' . self::MAX_FILES . ' arquivos por vez.');
            redirect('/imports');
        }

        $parser = new ClassListPdfParser();
        $classes = new SchoolClass();
        $results = [];
        $codes = [];

        foreach ($files as $file) {
            try {
                $this->validateFile($file);

                $parsed = $parser->parse($file['tmp_name']);

                if (isset($codes[$parsed['code']])) {
                    throw new RuntimeException("A turma {$parsed['code']} já está em outro arquivo desta importação.");
                }

                $codes[$parsed['code']] = true;

                $results[] = [
                    'ok' => true,
                    'file' => $file['name'],
                    'exists' => $classes->findBy('code', $parsed['code']) !== null,
                    'warnings' => $this->warnings($parsed),
                    'cpf_count' => count(array_filter(array_column($parsed['students'], 'cpf'))),
                    'data' => $parsed,
                ];
            } catch (RuntimeException $exception) {
                $results[] = ['ok' => false, 'file' => $file['name'], 'error' => $exception->getMessage()];
            }
        }

        Session::put(self::SESSION_KEY, $results);

        redirect('/imports/preview');
    }

    public function preview(): void
    {
        $results = Session::get(self::SESSION_KEY);

        if (!is_array($results) || $results === []) {
            redirect('/imports');
        }

        $valid = array_filter($results, fn ($result) => $result['ok']);

        View::render('imports/preview', [
            'title' => 'Conferir importação · Íris',
            'results' => $results,
            'validCount' => count($valid),
            'studentsCount' => array_sum(array_map(fn ($result) => count($result['data']['students']), $valid)),
        ]);
    }

    public function confirm(): void
    {
        $results = Session::get(self::SESSION_KEY);

        if (!is_array($results) || $results === []) {
            redirect('/imports');
        }

        $importer = new ClassImporter();
        $summary = ['classes' => 0, 'new_classes' => 0, 'created' => 0, 'updated' => 0];
        $failures = [];

        foreach ($results as $result) {
            if (!$result['ok']) {
                continue;
            }

            try {
                $imported = $importer->import($result['data']);

                $summary['classes']++;
                $summary['new_classes'] += $imported['class_created'] ? 1 : 0;
                $summary['created'] += $imported['created'];
                $summary['updated'] += $imported['updated'];
            } catch (Throwable) {
                $failures[] = $result['data']['code'];
            }
        }

        Session::forget(self::SESSION_KEY);

        Session::flash('success', sprintf(
            '%d turma(s) importada(s), %d nova(s). Alunos: %d novo(s), %d atualizado(s).',
            $summary['classes'],
            $summary['new_classes'],
            $summary['created'],
            $summary['updated']
        ));

        if ($failures !== []) {
            Session::flash('error', 'Falha ao importar: ' . implode(', ', $failures) . '. Tente essas turmas de novo.');
        }

        redirect('/classes');
    }

    public function cancel(): void
    {
        Session::forget(self::SESSION_KEY);
        redirect('/imports');
    }

    private function normalizeFiles(mixed $input): array
    {
        if (!is_array($input) || !isset($input['name']) || !is_array($input['name'])) {
            return [];
        }

        $files = [];

        foreach ($input['name'] as $index => $name) {
            if (($input['error'][$index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $files[] = [
                'name' => basename((string) $name),
                'tmp_name' => $input['tmp_name'][$index] ?? '',
                'size' => (int) ($input['size'][$index] ?? 0),
                'error' => (int) ($input['error'][$index] ?? UPLOAD_ERR_NO_FILE),
            ];
        }

        return $files;
    }

    private function validateFile(array $file): void
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Falha no envio do arquivo.');
        }

        if ($file['size'] > self::MAX_FILE_SIZE) {
            throw new RuntimeException('Arquivo maior que 5 MB.');
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('Arquivo inválido.');
        }

        if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'pdf') {
            throw new RuntimeException('O arquivo precisa ser .pdf.');
        }

        if ((new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) !== 'application/pdf') {
            throw new RuntimeException('O conteúdo do arquivo não é um PDF.');
        }
    }

    private function warnings(array $parsed): array
    {
        $warnings = [];

        foreach ($parsed['students'] as $student) {
            if (preg_match('/\s(DA|DE|DO|DAS|DOS|E)$/u', $student['name']) || !str_contains($student['name'], ' ')) {
                $warnings[] = "Nome possivelmente incompleto: {$student['enrollment']} {$student['name']}";
            }
        }

        foreach ($parsed['skipped'] as $student) {
            $warnings[] = "Não importado ({$student['status']}): {$student['enrollment']} {$student['name']}";
        }

        return $warnings;
    }
}