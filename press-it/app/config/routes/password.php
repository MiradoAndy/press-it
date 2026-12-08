<?php

use App\Controller\PasswordController;

/**
 * @var light
et\Router $router
 */

$router->get('/password/forgot', [PasswordController::class, 'showForgot']);
$router->post('/password/forgot', [PasswordController::class, 'sendLink']);
$router->get('/password/reset/@token:[a-f0-9]+', [PasswordController::class, 'showReset']);
$router->post('/password/reset/@token:[a-f0-9]+', [PasswordController::class, 'reset']);
