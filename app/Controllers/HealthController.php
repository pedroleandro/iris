<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use Throwable;

final class HealthController
{
    public function index(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            Database::connection()->query('SELECT 1');
            echo json_encode(['status' => 'ok', 'database' => 'ok']);
        } catch (Throwable) {
            http_response_code(503);
            echo json_encode(['status' => 'error', 'database' => 'unavailable']);
        }
    }
}