<?php

declare(strict_types=1);

namespace App\Support;

use flight\Session;

/**
 * Jeton CSRF de session, et jeton à usage unique contre le double envoi
 * des formulaires de création.
 */
class Csrf
{
    private const MAX_FORM_TOKENS = 20;

    public function __construct(private Session $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get('csrf');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf', $token);
        }

        return $token;
    }

    public function isValid(mixed $token): bool
    {
        return is_string($token) && hash_equals($this->token(), $token);
    }

    public function formToken(): string
    {
        $token = bin2hex(random_bytes(16));
        $tokens = (array) $this->session->get('forms', []);
        $tokens[] = $token;
        $this->session->set('forms', array_slice($tokens, -self::MAX_FORM_TOKENS));

        return $token;
    }

    /** @return bool false si le formulaire a déjà été envoyé */
    public function consumeFormToken(mixed $token): bool
    {
        $tokens = (array) $this->session->get('forms', []);
        if (!in_array($token, $tokens, true)) {
            return false;
        }
        $this->session->set('forms', array_values(array_diff($tokens, [$token])));

        return true;
    }
}
