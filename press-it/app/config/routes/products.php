<?php

use App\Controller\ProductController;
use flight\net\Router;

/**
 * @var light
et\Router $router
 * @var list<object> $staff
 * @var list<object> $management
 */

$router->group('/products', function (Router $router) {
    $router->get('', [ProductController::class, 'index']);
    $router->get('/@id:[0-9]+', [ProductController::class, 'show']);
}, $staff);

$router->group('/products', function (Router $router) {
    $router->get('/create', [ProductController::class, 'create']);
    $router->post('', [ProductController::class, 'store']);
    $router->get('/@id:[0-9]+/edit', [ProductController::class, 'edit']);
    $router->post('/@id:[0-9]+', [ProductController::class, 'update']);
}, $management);

$router->group('/products', function (Router $router) {
    $router->get('/@id:[0-9]+/delete', [ProductController::class, 'confirm']);
    $router->post('/@id:[0-9]+/delete', [ProductController::class, 'destroy']);
}, $management);
