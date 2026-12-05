<?php

declare(strict_types=1);

namespace App\Presenters;

final class StudentPresenter
{
    public static function toArray(array $student, ?array $viewer = null): array
    {
        $deliveredAt = $student['delivered_at'] !== null ? strtotime($student['delivered_at']) : null;
        $isDelivered = $deliveredAt !== null;

        $canUndo = $isDelivered && $viewer !== null && (
                ($viewer['role'] ?? null) === 'admin'
                || (int) $student['delivered_by'] === (int) $viewer['id']
            );

        return [
            'id' => (int) $student['id'],
            'name' => $student['name'],
            'enrollment' => $student['enrollment'],
            'position' => $student['position'] !== null ? (int) $student['position'] : null,
            'class_size' => (int) ($student['class_size'] ?? 0),
            'cpf' => mask_cpf($student['cpf']),
            'class_code' => $student['class_code'],
            'class_name' => $student['class_name'],
            'teacher' => $student['teacher'] ?? null,
            'table_color' => $student['table_color'],
            'table_label' => table_label($student['table_color']),
            'delivered' => $isDelivered,
            'delivered_by' => $student['delivered_by_name'],
            'delivered_at' => $deliveredAt === null ? null : date(
                date('Y-m-d', $deliveredAt) === date('Y-m-d') ? 'H:i:s' : 'd/m/Y H:i:s',
                $deliveredAt
            ),
            'can_undo' => $canUndo,
        ];
    }

    public static function collection(array $students, ?array $viewer = null): array
    {
        return array_map(fn (array $student) => self::toArray($student, $viewer), $students);
    }
}