<?php

use App\Controller\TrashController;
use flight\net\Router;

/**
 * @var light
et\Router $router
 * @var list<object> $management
 * @var list<object> $adminOnly
 */

$router->group('/trash', function (Router $router) {
    $router->get('', [TrashController::class, 'index']);
    $router->post('/@type/@id:[0-9]+/restore', [TrashController::class, 'restore']);
}, $management);

$router->group('/trash', function (Router $router) {
    $router->get('/@type/@id:[0-9]+/purge', [TrashController::class, 'confirm']);
    $router->post('/@type/@id:[0-9]+/purge', [TrashController::class, 'purge']);
}, $adminOnly);
