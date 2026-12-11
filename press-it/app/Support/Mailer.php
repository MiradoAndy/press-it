<?php

declare(strict_types=1);

namespace App\Support;

use App\Utils\Config;

/**
 * Envoi d'e-mail de développement : le message est écrit dans app/log/mails.log.
 * Pour envoyer de vrais e-mails, remplacer uniquement send() par un client SMTP.
 */
class Mailer
{
    public function __construct(private Config $config)
    {
    }

    /** Adresse complète d'une page, pour les liens envoyés par e-mail. */
    public function url(string $path): string
    {
        return rtrim((string) $this->config->get('app.public_url', 'http://localhost:8000'), '/') . $path;
    }

    public function send(string $to, string $subject, string $body): void
    {
        $file = (string) $this->config->get('mail.log_file', dirname(__DIR__) . '/log/mails.log');
        file_put_contents($file, "À : {$to}\nSujet : {$subject}\n{$body}\n---\n", FILE_APPEND | LOCK_EX);
    }
}
