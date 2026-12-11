<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Support\Web;

/** Tant que son adresse n'est pas vérifiée, un compte n'accède qu'à son profil. */
class VerifiedEmailMiddleware
{
    public function __construct(private Web $web)
    {
    }

    public function before(): void
    {
        $user = $this->web->auth->user();
        if ($user !== null && $user['email_verified_at'] === null) {
            $this->web->flash->error('Confirmez votre adresse e-mail pour accéder à cette page.');
            $this->web->app->redirect('/profile');
            exit;
        }
    }
}
