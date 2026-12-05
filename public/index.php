<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Core\Env;
use App\Core\Router;
use App\Core\Session;

Env::load(dirname(__DIR__) . '/.env');

date_default_timezone_set(Env::get('APP_TIMEZONE', 'America/Fortaleza'));

ini_set('display_errors', Env::bool('APP_DEBUG') ? '1' : '0');
error_reporting(E_ALL);

Session::start();

$router = new Router();

require __DIR__ . '/../config/routes.php';

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $uri);