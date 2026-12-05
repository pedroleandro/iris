<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Models\Student;
use App\Presenters\StudentPresenter;

final class SearchController
{
    private const MIN_LENGTH = 3;
    private const MAX_LENGTH = 60;

    public function search(): void
    {
        $term = trim(mb_substr((string) ($_GET['q'] ?? ''), 0, self::MAX_LENGTH));
        $table = (string) ($_GET['table'] ?? '');

        if (mb_strlen($term) < self::MIN_LENGTH) {
            json_response(['results' => []]);
        }

        $students = (new Student())->search($term, 10, $table !== '' ? $table : null);

        json_response(['results' => StudentPresenter::collection($students, Auth::user())]);
    }
}