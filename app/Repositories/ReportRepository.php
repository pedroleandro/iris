<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use PDOStatement;

final class ReportRepository
{
    private const EXPORT_LIMIT = 20000;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function classSummary(string $sort = 'code'): array
    {
        $rows = $this->query(
            'SELECT c.id, c.code, c.name AS course, c.teacher, c.table_color,
                    COUNT(s.id) AS total,
                    COALESCE(SUM(s.delivered_at IS NOT NULL), 0) AS delivered
             FROM classes c
             LEFT JOIN students s ON s.class_id = c.id
             GROUP BY c.id
             ORDER BY c.code'
        )->fetchAll();

        $rows = array_map(function (array $row): array {
            $total = (int) $row['total'];
            $delivered = (int) $row['delivered'];

            return [
                ...$row,
                'total' => $total,
                'delivered' => $delivered,
                'pending' => $total - $delivered,
                'percent' => $total > 0 ? (int) floor($delivered * 100 / $total) : 0,
            ];
        }, $rows);

        usort($rows, match ($sort) {
            'pending' => fn ($a, $b) => [$b['pending'], $a['code']] <=> [$a['pending'], $b['code']],
            'percent' => fn ($a, $b) => [$a['percent'], $a['code']] <=> [$b['percent'], $b['code']],
            default => fn ($a, $b) => strnatcmp($a['code'], $b['code']),
        });

        return $rows;
    }

    public function totals(array $classes): array
    {
        $empty = ['total' => 0, 'delivered' => 0, 'pending' => 0, 'percent' => 0];
        $totals = ['overall' => $empty, 'tables' => [], 'courses' => []];

        foreach ($classes as $class) {
            $table = $class['table_color'] ?? 'none';

            foreach ([['overall', null], ['tables', $table], ['courses', $class['course']]] as [$group, $key]) {
                $current = $key === null ? $totals[$group] : ($totals[$group][$key] ?? $empty);

                $current['total'] += $class['total'];
                $current['delivered'] += $class['delivered'];
                $current['pending'] += $class['pending'];
                $current['percent'] = $current['total'] > 0 ? (int) floor($current['delivered'] * 100 / $current['total']) : 0;

                if ($key === null) {
                    $totals[$group] = $current;
                } else {
                    $totals[$group][$key] = $current;
                }
            }
        }

        ksort($totals['courses']);

        return $totals;
    }

    public function filterOptions(): array
    {
        return [
            'courses' => $this->query('SELECT DISTINCT name FROM classes ORDER BY name')->fetchAll(PDO::FETCH_COLUMN),
            'teachers' => $this->query(
                "SELECT DISTINCT teacher FROM classes WHERE teacher IS NOT NULL AND teacher <> '' ORDER BY teacher"
            )->fetchAll(PDO::FETCH_COLUMN),
            'classes' => $this->query('SELECT id, code, name FROM classes ORDER BY code')->fetchAll(),
            'users' => $this->query('SELECT id, name FROM users ORDER BY name')->fetchAll(),
        ];
    }

    public function classProgress(int $classId): ?array
    {
        foreach ($this->classSummary() as $class) {
            if ((int) $class['id'] === $classId) {
                return $class;
            }
        }

        return null;
    }

    public function students(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->studentConditions($filters);

        return $this->paginate(
            "SELECT COUNT(*) FROM students s INNER JOIN classes c ON c.id = s.class_id WHERE {$where}",
            $this->studentsSql($where),
            $params,
            $page,
            $perPage
        );
    }

    public function studentsForExport(array $filters): array
    {
        [$where, $params] = $this->studentConditions($filters);

        return $this->query($this->studentsSql($where) . ' LIMIT ' . self::EXPORT_LIMIT, $params)->fetchAll();
    }

    public function history(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->historyConditions($filters);

        return $this->paginate(
            "SELECT COUNT(*) FROM delivery_logs l INNER JOIN students s ON s.id = l.student_id WHERE {$where}",
            $this->historySql($where),
            $params,
            $page,
            $perPage
        );
    }

    public function historyForExport(array $filters): array
    {
        [$where, $params] = $this->historyConditions($filters);

        return $this->query($this->historySql($where) . ' LIMIT ' . self::EXPORT_LIMIT, $params)->fetchAll();
    }

    public function studentName(int $studentId): ?string
    {
        $name = $this->query('SELECT name FROM students WHERE id = :id', ['id' => $studentId])->fetchColumn();

        return $name === false ? null : (string) $name;
    }

    private function studentsSql(string $where): string
    {
        return "SELECT s.id, s.name, s.enrollment, s.position, s.delivered_at,
                       c.id AS class_id, c.code AS class_code, c.name AS course, c.teacher, c.table_color,
                       u.name AS delivered_by_name,
                       (SELECT COUNT(*) FROM delivery_logs l
                        WHERE l.student_id = s.id AND l.action = 'undone') AS undo_count
                FROM students s
                INNER JOIN classes c ON c.id = s.class_id
                LEFT JOIN users u ON u.id = s.delivered_by
                WHERE {$where}
                ORDER BY c.code, s.position, s.name";
    }

    private function historySql(string $where): string
    {
        return "SELECT l.id, l.action, l.created_at,
                       u.name AS user_name,
                       s.id AS student_id, s.name AS student_name, s.enrollment,
                       c.code AS class_code, c.name AS course
                FROM delivery_logs l
                INNER JOIN students s ON s.id = l.student_id
                INNER JOIN classes c ON c.id = s.class_id
                INNER JOIN users u ON u.id = l.user_id
                WHERE {$where}
                ORDER BY l.id DESC";
    }

    private function studentConditions(array $filters): array
    {
        $conditions = ['1 = 1'];
        $params = [];

        if ($filters['status'] === 'delivered') {
            $conditions[] = 's.delivered_at IS NOT NULL';
        } elseif ($filters['status'] === 'pending') {
            $conditions[] = 's.delivered_at IS NULL';
        }

        if ($filters['course'] !== null) {
            $conditions[] = 'c.name = :course';
            $params['course'] = $filters['course'];
        }

        if ($filters['teacher'] !== null) {
            $conditions[] = 'c.teacher = :teacher';
            $params['teacher'] = $filters['teacher'];
        }

        if ($filters['class'] !== null) {
            $conditions[] = 's.class_id = :class_id';
            $params['class_id'] = $filters['class'];
        }

        if ($filters['class_search'] !== null) {
            [$condition, $searchParams] = $this->classSearchCondition($filters['class_search']);
            $conditions[] = $condition;
            $params = [...$params, ...$searchParams];
        }

        if ($filters['table'] === 'none') {
            $conditions[] = 'c.table_color IS NULL';
        } elseif ($filters['table'] !== null) {
            $conditions[] = 'c.table_color = :table';
            $params['table'] = $filters['table'];
        }

        if ($filters['user'] !== null) {
            $conditions[] = 's.delivered_by = :user_id';
            $params['user_id'] = $filters['user'];
        }

        if ($filters['q'] !== null) {
            $normalized = (string) preg_replace('/[^A-Z0-9 ]/', '', normalize_search($filters['q']));
            $words = array_slice(array_values(array_filter(explode(' ', $normalized))), 0, 5);

            foreach ($words as $index => $word) {
                $conditions[] = "(s.search_name LIKE :word{$index} OR s.enrollment LIKE :enrollment{$index})";
                $params["word{$index}"] = '%' . $word . '%';
                $params["enrollment{$index}"] = '%' . $word . '%';
            }
        }

        return [implode(' AND ', $conditions), $params];
    }

    private function historyConditions(array $filters): array
    {
        $conditions = ['1 = 1'];
        $params = [];

        if ($filters['action'] !== null) {
            $conditions[] = 'l.action = :action';
            $params['action'] = $filters['action'];
        }

        if ($filters['user'] !== null) {
            $conditions[] = 'l.user_id = :user_id';
            $params['user_id'] = $filters['user'];
        }

        if ($filters['class'] !== null) {
            $conditions[] = 's.class_id = :class_id';
            $params['class_id'] = $filters['class'];
        }

        if ($filters['student'] !== null) {
            $conditions[] = 'l.student_id = :student_id';
            $params['student_id'] = $filters['student'];
        }

        if ($filters['class_search'] !== null) {
            [$condition, $searchParams] = $this->classSearchCondition($filters['class_search']);
            $conditions[] = $condition;
            $params = [...$params, ...$searchParams];
        }

        return [implode(' AND ', $conditions), $params];
    }

    private function paginate(string $countSql, string $sql, array $params, int $page, int $perPage): array
    {
        $total = (int) $this->query($countSql, $params)->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        $items = $this->query("{$sql} LIMIT {$perPage} OFFSET {$offset}", $params)->fetchAll();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'from' => $total === 0 ? 0 : $offset + 1,
            'to' => $offset + count($items),
        ];
    }

    private function classSearchCondition(string $search): array
    {
        $term = '%' . addcslashes($search, '%_\\') . '%';

        return [
            '(c.code LIKE :class_code_search OR c.name LIKE :class_name_search OR c.teacher LIKE :class_teacher_search)',
            ['class_code_search' => $term, 'class_name_search' => $term, 'class_teacher_search' => $term],
        ];
    }

    private function query(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return $statement;
    }
}