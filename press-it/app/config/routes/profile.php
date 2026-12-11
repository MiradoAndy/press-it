<?php

use App\Controller\ProfileController;
use flight\net\Router;

/**
 * @var list<object> $account
 */

$router->group('/profile', function (Router $router) {
    $router->get('', [ProfileController::class, 'show']);
    $router->post('', [ProfileController::class, 'update']);
    $router->post('/password', [ProfileController::class, 'updatePassword']);
    $router->post('/preferences', [ProfileController::class, 'updatePreferences']);
}, $account);
