<?php

declare(strict_types=1);

namespace App\Repository;

/** Adresses inscrites aux nouvelles du pressing. */
class NewsletterRepository extends Repository
{
    /** Une adresse déjà inscrite est ignorée, sans le signaler au visiteur. */
    public function subscribe(string $email): void
    {
        $this->run(
            'INSERT OR IGNORE INTO newsletter_subscribers (email, created_at) VALUES (?, ?)',
            [$email, $this->now()]
        );
    }
}
