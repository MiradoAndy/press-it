<?php

use App\Controller\HomeController;

/**
 */

$router->get('/', [HomeController::class, 'index']);
$router->get('/hello', [HomeController::class, 'hello']);
