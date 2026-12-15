<?php

declare(strict_types=1);

namespace App\Api;

use App\Middleware\DeprecationMiddleware;

/** GET /api : versions disponibles et leur état. */
class VersionController
{
    public function __construct(private Response $response)
    {
    }

    public function index(): void
    {
        $this->response->ok(['versions' => [
            ['version' => 'v1', 'etat' => 'dépréciée', 'adresse' => '/api/v1', 'retrait' => DeprecationMiddleware::SUNSET],
            ['version' => 'v2', 'etat' => 'stable', 'adresse' => '/api/v2', 'retrait' => null],
        ]]);
    }
}
