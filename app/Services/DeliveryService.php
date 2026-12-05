<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DeliveryLog;
use App\Models\Student;

final class DeliveryService
{
    public function deliver(int $studentId, array $user, string $ip): array
    {
        $students = new Student();

        return $students->transaction(function () use ($students, $studentId, $user, $ip): array {
            if ($students->markDelivered($studentId, (int) $user['id'])) {
                $this->log($studentId, $user, 'delivered', $ip);

                return ['status' => 'delivered', 'student' => $students->findCard($studentId)];
            }

            $student = $students->findCard($studentId);

            return ['status' => $student === null ? 'not_found' : 'already', 'student' => $student];
        });
    }

    public function undo(int $studentId, array $user, string $ip): array
    {
        $students = new Student();

        return $students->transaction(function () use ($students, $studentId, $user, $ip): array {
            $isAdmin = ($user['role'] ?? null) === 'admin';

            if ($students->markUndelivered($studentId, (int) $user['id'], $isAdmin)) {
                $this->log($studentId, $user, 'undone', $ip);

                return ['status' => 'undone', 'student' => $students->findCard($studentId)];
            }

            $student = $students->findCard($studentId);

            return match (true) {
                $student === null => ['status' => 'not_found', 'student' => null],
                $student['delivered_at'] === null => ['status' => 'not_delivered', 'student' => $student],
                default => ['status' => 'forbidden', 'student' => $student],
            };
        });
    }

    private function log(int $studentId, array $user, string $action, string $ip): void
    {
        (new DeliveryLog())->create([
            'student_id' => $studentId,
            'user_id' => (int) $user['id'],
            'action' => $action,
            'ip_address' => $ip,
        ]);
    }
}