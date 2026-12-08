<?php

use App\Controller\OrderController;
use flight\net\Router;

/**
 * @var light
et\Router $router
 * @var list<object> $staff
 * @var list<object> $management
 */

$router->group('/orders', function (Router $router) {
    $router->get('', [OrderController::class, 'index']);
    $router->get('/@id:[0-9]+', [OrderController::class, 'show']);
}, $staff);

$router->group('/orders', function (Router $router) {
    $router->get('/create', [OrderController::class, 'create']);
    $router->post('', [OrderController::class, 'store']);
    $router->get('/@id:[0-9]+/edit', [OrderController::class, 'edit']);
    $router->post('/@id:[0-9]+', [OrderController::class, 'update']);
    $router->post('/@id:[0-9]+/status', [OrderController::class, 'changeStatus']);
}, $staff);

$router->group('/orders', function (Router $router) {
    $router->get('/@id:[0-9]+/delete', [OrderController::class, 'confirm']);
    $router->post('/@id:[0-9]+/delete', [OrderController::class, 'destroy']);
}, $management);
