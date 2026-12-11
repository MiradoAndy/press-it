<?php

use App\Controller\EmailController;
use flight\net\Router;

/**
 * @var list<object> $account
 */

$router->get('/email/verify/@token:[a-f0-9]+', [EmailController::class, 'verify']);
$router->group('/email', function (Router $router) {
    $router->post('/resend', [EmailController::class, 'resend']);
}, $account);
