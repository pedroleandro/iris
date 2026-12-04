<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Core\Router;

$router = new Router();

require __DIR__ . '/../config/routes.php';

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $uri);