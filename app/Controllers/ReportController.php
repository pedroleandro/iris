<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Repositories\ReportRepository;

final class ReportController
{
    private const STUDENTS_PER_PAGE = 25;
    private const HISTORY_PER_PAGE = 30;

    public function summary(): void
    {
        $filters = $this->summaryFilters();
        $reports = new ReportRepository();

        $classes = array_values(array_filter(
            $reports->classSummary($filters['sort']),
            fn (array $class) => $this->matchesSummaryFilters($class, $filters)
        ));

        View::render('reports/summary', [
            'title' => 'Relatórios · Íris',
            'classes' => $classes,
            'totals' => $reports->totals($classes),
            'filters' => $filters,
            'hasFilters' => array_filter($filters, fn ($value, $key) => $key !== 'sort' && $value !== null, ARRAY_FILTER_USE_BOTH) !== [],
            'options' => $reports->filterOptions(),
        ]);
    }

    public function students(): void
    {
        $filters = $this->studentFilters();
        $reports = new ReportRepository();

        View::render('reports/students', [
            'title' => 'Relatório de alunos · Íris',
            'filters' => $filters,
            'options' => $reports->filterOptions(),
            'classProgress' => $filters['class'] !== null ? $reports->classProgress($filters['class']) : null,
            'pagination' => $reports->students($filters, (int) ($_GET['page'] ?? 1), self::STUDENTS_PER_PAGE),
        ]);
    }

    public function studentsCsv(): void
    {
        $rows = (new ReportRepository())->studentsForExport($this->studentFilters());

        $this->csv('alunos', [
            'Turma', 'Curso', 'Docente', 'Mesa', 'Nº', 'Matrícula', 'Aluno',
            'Situação', 'Entregue por', 'Data/hora da entrega', 'Entregas desfeitas',
        ], array_map(fn (array $row) => [
            $row['class_code'],
            $row['course'],
            $row['teacher'],
            table_label($row['table_color']),
            $row['position'],
            $row['enrollment'],
            $row['name'],
            $row['delivered_at'] !== null ? 'Entregue' : 'Pendente',
            $row['delivered_by_name'],
            format_datetime($row['delivered_at']),
            $row['undo_count'],
        ], $rows));
    }

    public function history(): void
    {
        $filters = $this->historyFilters();
        $reports = new ReportRepository();

        View::render('reports/history', [
            'title' => 'Histórico de entregas · Íris',
            'filters' => $filters,
            'options' => $reports->filterOptions(),
            'studentName' => $filters['student'] !== null ? $reports->studentName($filters['student']) : null,
            'pagination' => $reports->history($filters, (int) ($_GET['page'] ?? 1), self::HISTORY_PER_PAGE),
        ]);
    }

    public function historyCsv(): void
    {
        $rows = (new ReportRepository())->historyForExport($this->historyFilters());

        $this->csv('historico', [
            'Data/hora', 'Ação', 'Usuário', 'Aluno', 'Matrícula', 'Turma', 'Curso',
        ], array_map(fn (array $row) => [
            format_datetime($row['created_at']),
            $row['action'] === 'delivered' ? 'Entregue' : 'Entrega desfeita',
            $row['user_name'],
            $row['student_name'],
            $row['enrollment'],
            $row['class_code'],
            $row['course'],
        ], $rows));
    }

    private function summaryFilters(): array
    {
        $sort = (string) ($_GET['sort'] ?? '');
        $situation = (string) ($_GET['situation'] ?? '');

        return [
            'class_search' => $this->classSearch(),
            'table' => $this->tableFilter(),
            'course' => $this->textFilter('course', 160),
            'teacher' => $this->textFilter('teacher', 160),
            'situation' => in_array($situation, ['pending', 'complete'], true) ? $situation : null,
            'sort' => in_array($sort, ['pending', 'percent'], true) ? $sort : 'code',
        ];
    }

    private function matchesSummaryFilters(array $class, array $filters): bool
    {
        $search = $filters['class_search'];

        if ($search !== null) {
            $found = false;

            foreach ([$class['code'], $class['course'], $class['teacher'] ?? ''] as $field) {
                if (mb_stripos(normalize_search((string) $field), normalize_search($search)) !== false) {
                    $found = true;
                    break;
                }
            }

            if (!$found) {
                return false;
            }
        }

        if ($filters['table'] !== null && ($class['table_color'] ?? 'none') !== $filters['table']) {
            return false;
        }

        if ($filters['course'] !== null && $class['course'] !== $filters['course']) {
            return false;
        }

        if ($filters['teacher'] !== null && ($class['teacher'] ?? null) !== $filters['teacher']) {
            return false;
        }

        return match ($filters['situation']) {
            'pending' => $class['pending'] > 0,
            'complete' => $class['total'] > 0 && $class['pending'] === 0,
            default => true,
        };
    }

    private function studentFilters(): array
    {
        $status = (string) ($_GET['status'] ?? '');

        return [
            'status' => in_array($status, ['delivered', 'pending'], true) ? $status : null,
            'course' => $this->textFilter('course', 160),
            'teacher' => $this->textFilter('teacher', 160),
            'class' => (int) ($_GET['class'] ?? 0) ?: null,
            'class_search' => $this->classSearch(),
            'table' => $this->tableFilter(),
            'user' => (int) ($_GET['user'] ?? 0) ?: null,
            'q' => $this->textFilter('q', 60),
        ];
    }

    private function historyFilters(): array
    {
        $action = (string) ($_GET['action'] ?? '');

        return [
            'action' => in_array($action, ['delivered', 'undone'], true) ? $action : null,
            'user' => (int) ($_GET['user'] ?? 0) ?: null,
            'class' => (int) ($_GET['class'] ?? 0) ?: null,
            'class_search' => $this->classSearch(),
            'student' => (int) ($_GET['student'] ?? 0) ?: null,
        ];
    }

    private function classSearch(): ?string
    {
        return $this->textFilter('class_search', 80);
    }

    private function tableFilter(): ?string
    {
        $table = (string) ($_GET['table'] ?? '');

        return in_array($table, ['blue', 'orange', 'none'], true) ? $table : null;
    }

    private function textFilter(string $key, int $maxLength): ?string
    {
        return trim(mb_substr((string) ($_GET[$key] ?? ''), 0, $maxLength)) ?: null;
    }

    private function csv(string $name, array $header, array $rows): never
    {
        $filename = sprintf('iris-%s-%s.csv', $name, date('Ymd-His'));

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store');

        $output = fopen('php://output', 'wb');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, $header, ';', '"', '');

        foreach ($rows as $row) {
            fputcsv($output, array_map(fn ($value) => csv_safe($value), $row), ';', '"', '');
        }

        fclose($output);
        exit;
    }
}