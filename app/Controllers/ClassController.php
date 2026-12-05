<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;
use App\Models\SchoolClass;

final class ClassController
{
    private const PER_PAGE = 10;

    public function index(): void
    {
        $onlyWithoutTable = ($_GET['filter'] ?? '') === 'pending';
        $page = (int) ($_GET['page'] ?? 1);
        $classes = new SchoolClass();

        View::render('classes/index', [
            'title' => 'Turmas e mesas · Íris',
            'pagination' => $classes->paginateWithStudentCount($page, self::PER_PAGE, $onlyWithoutTable),
            'summary' => $classes->summaryByTable(),
            'filter' => $onlyWithoutTable ? 'pending' : null,
            'success' => Session::pull('success'),
            'error' => Session::pull('error'),
        ]);
    }

    public function updateTable(): void
    {
        $classId = (int) ($_POST['class_id'] ?? 0);
        $color = (string) ($_POST['table_color'] ?? '');

        $back = url_with_query('/classes', [
            'filter' => ($_POST['filter'] ?? '') === 'pending' ? 'pending' : null,
            'page' => max(1, (int) ($_POST['page'] ?? 1)),
        ]);

        $classes = new SchoolClass();
        $class = $classes->find($classId);

        if ($class === null) {
            Session::flash('error', 'Turma não encontrada.');
            redirect($back);
        }

        if ($color !== '' && !in_array($color, SchoolClass::TABLE_COLORS, true)) {
            Session::flash('error', 'Cor de mesa inválida.');
            redirect($back);
        }

        $classes->setTableColor($classId, $color !== '' ? $color : null);

        Session::flash('success', "Turma {$class['code']}: " . table_label($color ?: null) . '.');

        redirect($back . '#class-' . $classId);
    }
}