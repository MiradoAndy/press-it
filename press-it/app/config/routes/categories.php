<?php

use App\Controller\CategoryController;
use flight\net\Router;

/**
 * @var light
et\Router $router
 * @var list<object> $staff
 * @var list<object> $management
 */

$router->group('/categories', function (Router $router) {
    $router->get('', [CategoryController::class, 'index']);
    $router->get('/@id:[0-9]+', [CategoryController::class, 'show']);
}, $staff);

$router->group('/categories', function (Router $router) {
    $router->get('/create', [CategoryController::class, 'create']);
    $router->post('', [CategoryController::class, 'store']);
    $router->get('/@id:[0-9]+/edit', [CategoryController::class, 'edit']);
    $router->post('/@id:[0-9]+', [CategoryController::class, 'update']);
}, $management);

$router->group('/categories', function (Router $router) {
    $router->get('/@id:[0-9]+/delete', [CategoryController::class, 'confirm']);
    $router->post('/@id:[0-9]+/delete', [CategoryController::class, 'destroy']);
}, $management);
