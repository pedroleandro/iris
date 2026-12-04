<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];

    public function get(string $path, array $action): void
    {
        $this->add('GET', $path, $action);
    }

    public function post(string $path, array $action): void
    {
        $this->add('POST', $path, $action);
    }

    public function dispatch(string $method, string $uri): void
    {
        $action = $this->routes[$method][$this->normalize($uri)] ?? null;

        if ($action === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Página não encontrada']);
            return;
        }

        [$controller, $methodName] = $action;

        (new $controller())->$methodName();
    }

    private function add(string $method, string $path, array $action): void
    {
        $this->routes[$method][$this->normalize($path)] = $action;
    }

    private function normalize(string $path): string
    {
        return rtrim($path, '/') ?: '/';
    }
}