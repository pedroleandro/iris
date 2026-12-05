<?php

use App\Controllers\AuthController;
use App\Controllers\ClassController;
use App\Controllers\DeliveryController;
use App\Controllers\HealthController;
use App\Controllers\HomeController;
use App\Controllers\ImportController;
use App\Controllers\PendingController;
use App\Controllers\SearchController;
use App\Controllers\ReportController;

$router->get('/login', [AuthController::class, 'showLogin'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth']);

$router->get('/', [HomeController::class, 'index'], ['auth']);
$router->get('/pending', [PendingController::class, 'index'], ['auth']);

$router->get('/api/search', [SearchController::class, 'search'], ['auth']);
$router->get('/api/stats', [HomeController::class, 'stats'], ['auth']);
$router->get('/api/deliveries/recent', [DeliveryController::class, 'recent'], ['auth']);
$router->post('/api/deliveries', [DeliveryController::class, 'deliver'], ['auth']);
$router->post('/api/deliveries/undo', [DeliveryController::class, 'undo'], ['auth']);

$router->get('/classes', [ClassController::class, 'index'], ['auth', 'admin']);
$router->post('/classes/table', [ClassController::class, 'updateTable'], ['auth', 'admin']);

$router->get('/imports', [ImportController::class, 'index'], ['auth', 'admin']);
$router->post('/imports', [ImportController::class, 'upload'], ['auth', 'admin']);
$router->get('/imports/preview', [ImportController::class, 'preview'], ['auth', 'admin']);
$router->post('/imports/confirm', [ImportController::class, 'confirm'], ['auth', 'admin']);
$router->post('/imports/cancel', [ImportController::class, 'cancel'], ['auth', 'admin']);

$router->get('/reports', [ReportController::class, 'summary'], ['auth', 'admin']);
$router->get('/reports/students', [ReportController::class, 'students'], ['auth', 'admin']);
$router->get('/reports/students.csv', [ReportController::class, 'studentsCsv'], ['auth', 'admin']);
$router->get('/reports/history', [ReportController::class, 'history'], ['auth', 'admin']);
$router->get('/reports/history.csv', [ReportController::class, 'historyCsv'], ['auth', 'admin']);

$router->get('/health', [HealthController::class, 'index']);