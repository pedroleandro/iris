<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractModel;

final class Student extends AbstractModel
{
    public const TABLE_FILTERS = ['blue', 'orange', 'none'];

    protected string $table = 'students';
    protected array $fillable = [
        'class_id',
        'enrollment',
        'position',
        'name',
        'search_name',
        'cpf',
        'delivered_at',
        'delivered_by',
    ];

    public function upsert(array $data): int
    {
        return $this->query(
            'INSERT INTO students (class_id, enrollment, position, name, search_name, cpf)
             VALUES (:class_id, :enrollment, :position, :name, :search_name, :cpf) AS new
             ON DUPLICATE KEY UPDATE
                 position = new.position,
                 name = new.name,
                 search_name = new.search_name,
                 cpf = COALESCE(new.cpf, students.cpf)',
            [
                'class_id' => $data['class_id'],
                'enrollment' => $data['enrollment'],
                'position' => $data['position'],
                'name' => $data['name'],
                'search_name' => $data['search_name'],
                'cpf' => $data['cpf'],
            ]
        )->rowCount();
    }

    public function search(string $term, int $limit = 10, ?string $preferredTable = null): array
    {
        $params = [];

        if (preg_match('/^[\d.\-\s]+$/', $term)) {
            $digits = only_digits($term);

            if (strlen($digits) < 3) {
                return [];
            }

            $where = "(s.cpf LIKE :cpf
                       OR SUBSTRING_INDEX(s.enrollment, '.', -1) = :enrollment_tail
                       OR REPLACE(s.enrollment, '.', '') = :enrollment_full)";

            $params = [
                'cpf' => $digits . '%',
                'enrollment_tail' => $digits,
                'enrollment_full' => $digits,
            ];
        } else {
            $normalized = (string) preg_replace('/[^A-Z0-9 ]/', '', normalize_search($term));
            $words = array_slice(array_values(array_filter(explode(' ', $normalized))), 0, 5);

            if ($words === []) {
                return [];
            }

            $conditions = [];

            foreach ($words as $index => $word) {
                $conditions[] = "s.search_name LIKE :word{$index}";
                $params["word{$index}"] = '%' . $word . '%';
            }

            $where = implode(' AND ', $conditions);
        }

        $orderBy = 's.delivered_at IS NOT NULL, s.name';

        if (in_array($preferredTable, SchoolClass::TABLE_COLORS, true)) {
            $orderBy = '(c.table_color <=> :preferred) DESC, ' . $orderBy;
            $params['preferred'] = $preferredTable;
        }

        return $this->query($this->cardQuery($where, $orderBy, max(1, min($limit, 20))), $params)->fetchAll();
    }

    public function findCard(int $id): ?array
    {
        $row = $this->query($this->cardQuery('s.id = :id'), ['id' => $id])->fetch();

        return $row ?: null;
    }

    public function recentByUser(int $userId, int $limit = 5): array
    {
        return $this->query(
            $this->cardQuery('s.delivered_by = :user', 's.delivered_at DESC', $limit),
            ['user' => $userId]
        )->fetchAll();
    }

    public function markDelivered(int $id, int $userId): bool
    {
        return $this->query(
                'UPDATE students SET delivered_at = NOW(), delivered_by = :user
             WHERE id = :id AND delivered_at IS NULL',
                ['user' => $userId, 'id' => $id]
            )->rowCount() === 1;
    }

    public function markUndelivered(int $id, int $userId, bool $isAdmin): bool
    {
        return $this->query(
                'UPDATE students SET delivered_at = NULL, delivered_by = NULL
             WHERE id = :id AND delivered_at IS NOT NULL
               AND (delivered_by = :user OR :admin = 1)',
                ['id' => $id, 'user' => $userId, 'admin' => $isAdmin ? 1 : 0]
            )->rowCount() === 1;
    }

    public function pendingPaginated(?string $table, ?int $classId, int $page, int $perPage): array
    {
        $conditions = ['s.delivered_at IS NULL'];
        $params = [];

        if ($table === 'none') {
            $conditions[] = 'c.table_color IS NULL';
        } elseif (in_array($table, SchoolClass::TABLE_COLORS, true)) {
            $conditions[] = 'c.table_color = :table';
            $params['table'] = $table;
        }

        if ($classId !== null) {
            $conditions[] = 's.class_id = :class_id';
            $params['class_id'] = $classId;
        }

        $where = implode(' AND ', $conditions);

        $total = (int) $this->query(
            "SELECT COUNT(*) FROM students s INNER JOIN classes c ON c.id = s.class_id WHERE {$where}",
            $params
        )->fetchColumn();

        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        $items = $this->query(
            $this->cardQuery($where, 'c.code, s.position, s.name', $perPage, $offset),
            $params
        )->fetchAll();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'from' => $total === 0 ? 0 : $offset + 1,
            'to' => $offset + count($items),
        ];
    }

    public function stats(): array
    {
        $empty = ['total' => 0, 'delivered' => 0, 'pending' => 0, 'percent' => 0];

        $stats = [
            ...$empty,
            'tables' => ['blue' => $empty, 'orange' => $empty, 'none' => $empty],
        ];

        $rows = $this->query(
            'SELECT c.table_color,
                    COUNT(s.id) AS total,
                    COALESCE(SUM(s.delivered_at IS NOT NULL), 0) AS delivered
             FROM students s
             INNER JOIN classes c ON c.id = s.class_id
             GROUP BY c.table_color'
        )->fetchAll();

        foreach ($rows as $row) {
            $stats['tables'][$row['table_color'] ?? 'none'] = $this->summarize((int) $row['total'], (int) $row['delivered']);
            $stats['total'] += (int) $row['total'];
            $stats['delivered'] += (int) $row['delivered'];
        }

        return [...$stats, ...$this->summarize($stats['total'], $stats['delivered'])];
    }

    private function summarize(int $total, int $delivered): array
    {
        return [
            'total' => $total,
            'delivered' => $delivered,
            'pending' => $total - $delivered,
            'percent' => $total > 0 ? (int) floor($delivered * 100 / $total) : 0,
        ];
    }

    private function cardQuery(string $where, string $orderBy = 's.name', int $limit = 1, int $offset = 0): string
    {
        return "SELECT s.id, s.name, s.enrollment, s.position, s.cpf, s.delivered_at, s.delivered_by,
                       c.code AS class_code, c.name AS class_name, c.teacher, c.table_color,
                       u.name AS delivered_by_name,
                       (SELECT COUNT(*) FROM students x WHERE x.class_id = s.class_id) AS class_size
                FROM students s
                INNER JOIN classes c ON c.id = s.class_id
                LEFT JOIN users u ON u.id = s.delivered_by
                WHERE {$where}
                ORDER BY {$orderBy}
                LIMIT {$limit} OFFSET {$offset}";
    }
}