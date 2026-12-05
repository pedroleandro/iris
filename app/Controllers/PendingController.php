<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\SchoolClass;
use App\Models\Student;

final class PendingController
{
    private const PER_PAGE = 20;

    public function index(): void
    {
        $table = in_array($_GET['table'] ?? '', Student::TABLE_FILTERS, true) ? $_GET['table'] : null;
        $classId = (int) ($_GET['class'] ?? 0) ?: null;

        View::render('pending/index', [
            'title' => 'Pendentes · Íris',
            'pagination' => (new Student())->pendingPaginated($table, $classId, (int) ($_GET['page'] ?? 1), self::PER_PAGE),
            'classes' => (new SchoolClass())->options(),
            'table' => $table,
            'classId' => $classId,
        ]);
    }
}