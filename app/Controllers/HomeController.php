<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\Student;

final class HomeController
{
    public function index(): void
    {
        View::render('home', [
            'title' => 'Busca · Íris',
            'stats' => (new Student())->stats(),
        ]);
    }

    public function stats(): void
    {
        json_response((new Student())->stats());
    }
}