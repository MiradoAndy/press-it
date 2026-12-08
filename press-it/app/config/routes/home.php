<?php

use App\Controller\HomeController;

/**
 * @var light
et\Router $router
 */

$router->get('/', [HomeController::class, 'index']);
$router->get('/hello', [HomeController::class, 'hello']);

$router->post('/newsletter', [HomeController::class, 'subscribe']);
