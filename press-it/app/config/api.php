<?php

/**
 * Routes de l'API REST, sous /api (le contrôle d'accès est posé sur le groupe /api).
 *
 * @var \flight\net\Router $router
 */

use App\Api\V1\OrderControllerV1;
use App\Api\V2\OrderControllerV2;
use App\Middleware\DeprecationMiddleware;
use flight\net\Router;

$router->group('/v1', function (Router $router) {
    $router->get('/orders', [OrderControllerV1::class, 'index']);
    $router->get('/orders/@id:[0-9]+', [OrderControllerV1::class, 'show']);
    $router->post('/orders', [OrderControllerV1::class, 'store']);
    $router->put('/orders/@id:[0-9]+', [OrderControllerV1::class, 'update']);
    $router->delete('/orders/@id:[0-9]+', [OrderControllerV1::class, 'destroy']);
}, [DeprecationMiddleware::class]);

$router->group('/v2', function (Router $router) {
    $router->get('/orders', [OrderControllerV2::class, 'index']);
    $router->get('/orders/@id:[0-9]+', [OrderControllerV2::class, 'show']);
    $router->post('/orders', [OrderControllerV2::class, 'store']);
    $router->put('/orders/@id:[0-9]+', [OrderControllerV2::class, 'update']);
    $router->delete('/orders/@id:[0-9]+', [OrderControllerV2::class, 'destroy']);
});
