<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractModel;

final class SchoolClass extends AbstractModel
{
    public const TABLE_COLORS = ['blue', 'orange'];

    protected string $table = 'classes';
    protected array $fillable = ['code', 'name', 'teacher', 'start_date', 'end_date', 'table_color'];

    public function paginateWithStudentCount(int $page, int $perPage, bool $onlyWithoutTable = false): array
    {
        $where = $onlyWithoutTable ? 'WHERE c.table_color IS NULL' : '';

        $total = (int) $this->query("SELECT COUNT(*) FROM classes c {$where}")->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        $items = $this->query(
            "SELECT c.*,
                    COUNT(s.id) AS students_count,
                    COALESCE(SUM(s.delivered_at IS NOT NULL), 0) AS delivered_count
             FROM classes c
             LEFT JOIN students s ON s.class_id = c.id
             {$where}
             GROUP BY c.id
             ORDER BY c.code
             LIMIT {$perPage} OFFSET {$offset}"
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

    public function summaryByTable(): array
    {
        $summary = ['blue' => 0, 'orange' => 0, 'none' => 0];

        $rows = $this->query(
            'SELECT table_color, COUNT(*) AS total FROM classes GROUP BY table_color'
        )->fetchAll();

        foreach ($rows as $row) {
            $summary[$row['table_color'] ?? 'none'] = (int) $row['total'];
        }

        return $summary;
    }

    public function setTableColor(int $id, ?string $color): void
    {
        $this->query(
            'UPDATE classes SET table_color = :color WHERE id = :id',
            ['color' => $color, 'id' => $id]
        );
    }

    public function options(): array
    {
        return $this->query('SELECT id, code FROM classes ORDER BY code')->fetchAll();
    }
}