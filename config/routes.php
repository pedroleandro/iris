<?php

use App\Controllers\HealthController;
use App\Controllers\HomeController;

$router->get('/', [HomeController::class, 'index']);
$router->get('/health', [HealthController::class, 'index']);