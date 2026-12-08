<?php

use App\Controller\CustomerController;
use flight\net\Router;

/**
 * @var light
et\Router $router
 * @var list<object> $staff
 * @var list<object> $management
 */

$router->group('/customers', function (Router $router) {
    $router->get('', [CustomerController::class, 'index']);
    $router->get('/@id:[0-9]+', [CustomerController::class, 'show']);
}, $staff);

$router->group('/customers', function (Router $router) {
    $router->get('/create', [CustomerController::class, 'create']);
    $router->post('', [CustomerController::class, 'store']);
    $router->get('/@id:[0-9]+/edit', [CustomerController::class, 'edit']);
    $router->post('/@id:[0-9]+', [CustomerController::class, 'update']);
}, $staff);

$router->group('/customers', function (Router $router) {
    $router->get('/@id:[0-9]+/delete', [CustomerController::class, 'confirm']);
    $router->post('/@id:[0-9]+/delete', [CustomerController::class, 'destroy']);
}, $management);
