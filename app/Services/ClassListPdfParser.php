<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class ClassListPdfParser
{
    private const APPROVED = 'Aprovado';
    private const STATUSES = 'Aprovado|Reprovado|Evadido|Desistente|Cancelado|Transferido|Trancado|Cursando';

    public function parse(string $pdfPath): array
    {
        return $this->parseText($this->extractText($pdfPath));
    }

    public function parseText(string $text): array
    {
        $lines = preg_split('/\R/u', $text) ?: [];

        $class = [
            'code' => $this->match('/Turma:\s*(\d{4}\.\d+\.\d+)/u', $text),
            'name' => $this->match('/Turma:\s*\d{4}\.\d+\.\d+\s*-\s*(.+?)(?:\s{2,}|$)/um', $text),
            'teacher' => rtrim((string) $this->match('/Docente\(s\):\s*(.+?)(?:\s{2,}|$)/um', $text), '. '),
            'start_date' => $this->toDate($this->match('/Data de In[íi]cio da Turma:\s*(\d{2}\/\d{2}\/\d{4})/u', $text)),
            'end_date' => $this->toDate($this->match('/Data de T[ée]rmino da Turma:\s*(\d{2}\/\d{2}\/\d{4})/u', $text)),
        ];

        if ($class['code'] === null) {
            throw new RuntimeException('Código da turma não encontrado no PDF.');
        }

        $students = [];
        $skipped = [];
        $total = count($lines);

        for ($i = 0; $i < $total; $i++) {
            $pattern = '/^\s*(\d{1,3})\s+(\d{4}\.\d+\.\d+)\s+(.+?)\s+(' . self::STATUSES . ')\b/u';

            if (!preg_match($pattern, $lines[$i], $row)) {
                continue;
            }

            [$name, $cpf] = $this->splitCpf($row[3]);

            while ($i + 1 < $total && $this->isNameContinuation($lines[$i + 1])) {
                $name .= ' ' . trim($lines[++$i]);
            }

            $student = [
                'position' => (int) $row[1],
                'enrollment' => $row[2],
                'name' => $this->cleanName($name),
                'cpf' => $cpf,
                'status' => $row[4],
            ];

            if ($student['status'] !== self::APPROVED) {
                $skipped[$student['enrollment']] = $student;
                continue;
            }

            $students[$student['enrollment']] = $student;
        }

        if ($students === [] && $skipped === []) {
            throw new RuntimeException('Nenhum aluno encontrado no PDF.');
        }

        return [
            ...$class,
            'students' => array_values($students),
            'skipped' => array_values($skipped),
        ];
    }

    private function extractText(string $pdfPath): string
    {
        if (!is_file($pdfPath)) {
            throw new RuntimeException('Arquivo PDF não encontrado.');
        }

        $command = sprintf('pdftotext -layout -enc UTF-8 %s - 2>/dev/null', escapeshellarg($pdfPath));
        $output = shell_exec($command);

        if (!is_string($output) || trim($output) === '') {
            throw new RuntimeException('Não foi possível ler o PDF.');
        }

        return $output;
    }

    private function isNameContinuation(string $line): bool
    {
        return preg_match('/^\s{10,}[\p{Lu}][\p{Lu}\s\'.-]*$/u', rtrim($line)) === 1;
    }

    private function splitCpf(string $text): array
    {
        if (preg_match('/(\d{3}\.?\d{3}\.?\d{3}-?\d{2})/u', $text, $match)) {
            $name = trim(str_replace($match[1], '', $text));

            return [$name, preg_replace('/\D/', '', $match[1])];
        }

        return [$text, null];
    }

    private function cleanName(string $name): string
    {
        $name = str_replace('*', '', $name);

        return trim((string) preg_replace('/\s+/u', ' ', $name));
    }

    private function match(string $pattern, string $text): ?string
    {
        return preg_match($pattern, $text, $match) ? trim($match[1]) : null;
    }

    private function toDate(?string $date): ?string
    {
        if ($date === null) {
            return null;
        }

        [$day, $month, $year] = explode('/', $date);

        return "{$year}-{$month}-{$day}";
    }
}