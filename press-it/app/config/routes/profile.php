<?php

use App\Controller\ProfileController;
use flight\net\Router;

/**
 * @var light
et\Router $router
 * @var list<object> $staff
 */

$router->group('/profile', function (Router $router) {
    $router->get('', [ProfileController::class, 'show']);
    $router->post('', [ProfileController::class, 'update']);
    $router->post('/password', [ProfileController::class, 'updatePassword']);
}, $staff);
