<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $view, array $data = []): void
    {
        $viewsPath = dirname(__DIR__, 2) . '/resources/views';

        extract($data, EXTR_SKIP);

        ob_start();
        require "{$viewsPath}/{$view}.php";
        $content = ob_get_clean();

        require "{$viewsPath}/layout.php";
    }
}