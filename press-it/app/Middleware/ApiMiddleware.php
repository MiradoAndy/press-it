<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Api\Response;
use App\Domain\Role;
use App\Support\Web;

/**
 * Contrôle de toute route /api : compte connecté (session), adresse vérifiée,
 * et corps JSON pour les envois. Les erreurs sont renvoyées en JSON,
 * jamais en page HTML ni en redirection.
 */
class ApiMiddleware
{
    public function __construct(private Web $web, private Response $response)
    {
    }

    public function before(): void
    {
        $user = $this->web->auth->user();
        if ($user === null) {
            $this->response->error('Connexion requise.', 401, 'UNAUTHENTICATED');
        }
        if (!$this->web->auth->hasRole(Role::EMPLOYEE, Role::MANAGER, Role::ADMIN)) {
            $this->response->error('Accès refusé.', 403, 'FORBIDDEN');
        }
        if ($user['email_verified_at'] === null) {
            $this->response->error('Confirmez votre adresse e-mail pour utiliser l\'API.', 403, 'EMAIL_NOT_VERIFIED');
        }

        // Un formulaire d'un autre site ne peut pas envoyer du JSON sans autorisation du navigateur :
        // exiger ce type protège les envois sans jeton CSRF.
        $request = $this->web->app->request();
        $type = strtolower((string) $request->type);
        if (in_array($request->method, ['POST', 'PUT'], true) && !str_starts_with($type, 'application/json')) {
            $this->response->error('En-tête Content-Type: application/json obligatoire.', 415, 'UNSUPPORTED_MEDIA_TYPE');
        }
    }
}
