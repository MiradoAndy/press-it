<?php

use App\Controller\UserController;
use flight\net\Router;

/**
 * @var light
et\Router $router
 * @var list<object> $adminOnly
 */

$router->group('', function (Router $router) {
    $router->get('/users', [UserController::class, 'index']);
    $router->post('/users/@id:[0-9]+', [UserController::class, 'update']);
    $router->get('/journal', [UserController::class, 'journal']);
}, $adminOnly);
