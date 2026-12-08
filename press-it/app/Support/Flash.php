<?php

declare(strict_types=1);

namespace App\Support;

use flight\Session;

/** Message de succès ou d'erreur affiché sur la page suivante. */
class Flash
{
    public function __construct(private Session $session)
    {
    }

    public function success(string $message): void
    {
        $this->session->set('flash', ['type' => 'success', 'message' => $message]);
    }

    public function error(string $message): void
    {
        $this->session->set('flash', ['type' => 'error', 'message' => $message]);
    }

    /** @return array{type:string,message:string}|null */
    public function pull(): ?array
    {
        $flash = $this->session->get('flash');
        if ($flash !== null) {
            $this->session->delete('flash');
        }

        return $flash;
    }
}
