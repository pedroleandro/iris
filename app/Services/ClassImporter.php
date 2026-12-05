<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SchoolClass;
use App\Models\Student;

final class ClassImporter
{
    public function import(array $parsed): array
    {
        $classes = new SchoolClass();
        $students = new Student();

        return $classes->transaction(function () use ($parsed, $classes, $students): array {
            $classData = [
                'code' => $parsed['code'],
                'name' => $parsed['name'],
                'teacher' => $parsed['teacher'],
                'start_date' => $parsed['start_date'],
                'end_date' => $parsed['end_date'],
            ];

            $existing = $classes->findBy('code', $parsed['code']);

            if ($existing !== null) {
                $classId = (int) $existing['id'];
                $classes->update($classId, $classData);
            } else {
                $classId = $classes->create($classData);
            }

            $created = 0;
            $updated = 0;

            foreach ($parsed['students'] as $student) {
                $affected = $students->upsert([
                    'class_id' => $classId,
                    'enrollment' => $student['enrollment'],
                    'position' => $student['position'],
                    'name' => $student['name'],
                    'search_name' => normalize_search($student['name']),
                    'cpf' => $student['cpf'],
                ]);

                if ($affected === 1) {
                    $created++;
                } elseif ($affected === 2) {
                    $updated++;
                }
            }

            return [
                'code' => $parsed['code'],
                'class_created' => $existing === null,
                'created' => $created,
                'updated' => $updated,
            ];
        });
    }
}