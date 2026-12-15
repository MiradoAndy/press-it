<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\net\Response;

/**
 * Annonce le retrait de la v1 par les en-têtes HTTP Deprecation, Sunset et Link,
 * sans toucher au corps des réponses. La v2 n'est pas concernée.
 */
class DeprecationMiddleware
{
    /** Date de retrait annoncée (voir docs/API.md). */
    public const SUNSET = 'Wed, 30 Jun 2027 23:59:59 GMT';

    public function __construct(private Engine $app)
    {
    }

    public function before(): void
    {
        self::announce($this->app->response(), (string) parse_url($this->app->request()->url, PHP_URL_PATH));
    }

    /** Ajoute les en-têtes si l'adresse appartient à la v1 (réponses d'erreur comprises). */
    public static function announce(Response $response, string $path): void
    {
        if (preg_match('#^/api/v1(/|$)#', $path) !== 1) {
            return;
        }
        $response->setHeader('Deprecation', 'true');
        $response->setHeader('Sunset', self::SUNSET);
        $response->setHeader('Link', '<' . preg_replace('#^/api/v1#', '/api/v2', $path) . '>; rel="successor-version"');
    }
}
