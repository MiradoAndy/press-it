<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Support\Web;

/** Refuse tout envoi POST sans le jeton de la session. */
class CsrfMiddleware
{
    public function __construct(private Web $web)
    {
    }

    public function before(): void
    {
        $request = $this->web->app->request();
        if ($request->method === 'POST' && !$this->web->csrf->isValid($request->data['_csrf'] ?? null)) {
            $this->web->abort(403);
        }
    }
}
