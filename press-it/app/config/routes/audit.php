<?php

use App\Controller\AuditController;
use flight\net\Router;

/**
 * @var list<object> $adminOnly
 */

$router->group('/admin', function (Router $router) {
    $router->get('/journal', [AuditController::class, 'index']);
}, $adminOnly);
