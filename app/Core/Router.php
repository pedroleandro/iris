<?php

declare(strict_types=1);

namespace App\Core;

use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\GuestMiddleware;

final class Router
{
    private const MIDDLEWARE = [
        'auth' => AuthMiddleware::class,
        'guest' => GuestMiddleware::class,
        'admin' => AdminMiddleware::class,
    ];

    private array $routes = [];

    public function get(string $path, array $action, array $middleware = []): void
    {
        $this->add('GET', $path, $action, $middleware);
    }

    public function post(string $path, array $action, array $middleware = []): void
    {
        $this->add('POST', $path, $action, $middleware);
    }

    public function dispatch(string $method, string $uri): void
    {
        $method = $method === 'HEAD' ? 'GET' : $method;

        $route = $this->routes[$method][$this->normalize($uri)] ?? null;

        if ($route === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Página não encontrada']);
            return;
        }

        if ($method === 'POST' && !Csrf::validate($_POST['_token'] ?? null)) {
            http_response_code(419);
            View::render('errors/419', ['title' => 'Sessão expirada']);
            return;
        }

        foreach ($route['middleware'] as $name) {
            $middleware = self::MIDDLEWARE[$name];
            (new $middleware())->handle();
        }

        [$controller, $methodName] = $route['action'];

        (new $controller())->$methodName();
    }

    private function add(string $method, string $path, array $action, array $middleware): void
    {
        $this->routes[$method][$this->normalize($path)] = [
            'action' => $action,
            'middleware' => $middleware,
        ];
    }

    private function normalize(string $path): string
    {
        return rtrim($path, '/') ?: '/';
    }
}