<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Support\Web;

/**
 * Contrôle côté serveur : un visiteur est envoyé vers la connexion,
 * un rôle non autorisé reçoit une page 403.
 */
class RoleMiddleware
{
    /** @var list<string> */
    private array $roles;

    public function __construct(private Web $web, string ...$roles)
    {
        $this->roles = array_values($roles);
    }

    public function before(): void
    {
        if ($this->web->auth->user() === null) {
            $this->web->flash->error('Connectez-vous pour continuer.');
            $this->web->app->redirect('/login');
            exit;
        }
        if (!$this->web->auth->hasRole(...$this->roles)) {
            $this->web->abort(403);
        }
    }
}
