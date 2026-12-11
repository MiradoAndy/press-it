<?php

declare(strict_types=1);

namespace App\Repository;

/** Limite les e-mails envoyés à une même adresse : 3 demandes par période de 15 minutes. */
class MailRequestRepository extends Repository
{
    private const MAX_REQUESTS = 3;
    private const WINDOW = 900; // secondes

    /** Enregistre la demande et renvoie false si la limite est atteinte. */
    public function allow(string $kind, string $email): bool
    {
        $this->run('DELETE FROM mail_requests WHERE requested_at <= ?', [date('Y-m-d H:i:s', time() - self::WINDOW)]);
        $sent = $this->scalar('SELECT COUNT(*) FROM mail_requests WHERE kind = ? AND email = ?', [$kind, $email]);
        if ($sent >= self::MAX_REQUESTS) {
            return false;
        }
        $this->run(
            'INSERT INTO mail_requests (kind, email, requested_at) VALUES (?, ?, ?)',
            [$kind, $email, $this->now()]
        );

        return true;
    }
}
