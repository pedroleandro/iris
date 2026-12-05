<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Models\Student;
use App\Presenters\StudentPresenter;
use App\Services\DeliveryService;

final class DeliveryController
{
    public function deliver(): void
    {
        $user = Auth::user();
        $result = (new DeliveryService())->deliver((int) ($_POST['student_id'] ?? 0), $user, client_ip());
        $student = $result['student'] ? StudentPresenter::toArray($result['student'], $user) : null;

        match ($result['status']) {
            'delivered' => json_response(['status' => 'delivered', 'student' => $student]),
            'already' => json_response([
                'status' => 'already',
                'message' => sprintf(
                    'Este certificado já foi entregue%s às %s.',
                    $student['delivered_by'] ? " por {$student['delivered_by']}" : '',
                    $student['delivered_at']
                ),
                'student' => $student,
            ], 409),
            default => json_response(['status' => 'not_found', 'message' => 'Aluno não encontrado.'], 404),
        };
    }

    public function undo(): void
    {
        $user = Auth::user();
        $result = (new DeliveryService())->undo((int) ($_POST['student_id'] ?? 0), $user, client_ip());
        $student = $result['student'] ? StudentPresenter::toArray($result['student'], $user) : null;

        match ($result['status']) {
            'undone' => json_response(['status' => 'undone', 'student' => $student]),
            'not_delivered' => json_response([
                'status' => 'not_delivered',
                'message' => 'Esta entrega já tinha sido desfeita.',
                'student' => $student,
            ], 409),
            'forbidden' => json_response([
                'status' => 'forbidden',
                'message' => 'Só quem entregou ou um administrador pode desfazer.',
                'student' => $student,
            ], 403),
            default => json_response(['status' => 'not_found', 'message' => 'Aluno não encontrado.'], 404),
        };
    }

    public function recent(): void
    {
        $user = Auth::user();

        json_response([
            'results' => StudentPresenter::collection((new Student())->recentByUser((int) $user['id']), $user),
        ]);
    }
}