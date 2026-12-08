<?php

use App\Controller\DashboardController;
use flight\net\Router;

/**
 * @var light
et\Router $router
 * @var list<object> $management
 */

$router->group('', function (Router $router) {
    $router->get('/dashboard', [DashboardController::class, 'index']);
}, $management);
