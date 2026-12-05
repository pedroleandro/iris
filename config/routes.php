<?php

use App\Controllers\AuthController;
use App\Controllers\HealthController;
use App\Controllers\HomeController;

$router->get('/login', [AuthController::class, 'showLogin'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth']);

$router->get('/', [HomeController::class, 'index'], ['auth']);

$router->get('/health', [HealthController::class, 'index']);