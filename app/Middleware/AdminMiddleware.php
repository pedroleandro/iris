<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\View;

final class AdminMiddleware implements Middleware
{
    public function handle(): void
    {
        if (!Auth::check()) {
            redirect('/login');
        }

        if (!Auth::isAdmin()) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Acesso negado']);
            exit;
        }
    }
}