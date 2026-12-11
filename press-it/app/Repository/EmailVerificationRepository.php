<?php

declare(strict_types=1);

namespace App\Repository;

/** Liens de vérification d'adresse. Une demande par compte : la dernière remplace les précédentes. */
class EmailVerificationRepository extends Repository
{
    private const LIFETIME = 86400; // 24 heures

    /** Seule l'empreinte du jeton est stockée. */
    public function create(int $userId, string $email): string
    {
        $token = bin2hex(random_bytes(32));
        $this->delete($userId);
        $this->run(
            'INSERT INTO email_verifications (user_id, email, token_hash, expires_at) VALUES (?, ?, ?, ?)',
            [$userId, $email, hash('sha256', $token), date('Y-m-d H:i:s', time() + self::LIFETIME)]
        );

        return $token;
    }

    /** @return array<string,mixed>|null La demande (user_id, email), si le lien est encore valable */
    public function findByToken(string $token): ?array
    {
        return $this->one(
            'SELECT user_id, email FROM email_verifications WHERE token_hash = ? AND expires_at > ?',
            [hash('sha256', $token), $this->now()]
        );
    }

    /** Adresse qui attend une confirmation, même si son lien a expiré. */
    public function pendingEmail(int $userId): ?string
    {
        $row = $this->one('SELECT email FROM email_verifications WHERE user_id = ?', [$userId]);

        return $row === null ? null : (string) $row['email'];
    }

    public function delete(int $userId): void
    {
        $this->run('DELETE FROM email_verifications WHERE user_id = ?', [$userId]);
    }
}
