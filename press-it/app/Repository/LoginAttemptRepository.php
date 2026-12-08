<?php

declare(strict_types=1);

namespace App\Repository;

/** Après 5 échecs en 3 minutes, un e-mail est bloqué pour l'adresse IP qui essaie. */
class LoginAttemptRepository extends Repository
{
    private const MAX_FAILURES = 5;
    private const WINDOW = 180; // secondes

    /** Secondes à attendre avant de pouvoir réessayer ; 0 si rien n'est bloqué. */
    public function secondsBlocked(string $email, string $ip): int
    {
        // Le blocage dure tant que le 5e échec le plus récent reste dans la fenêtre.
        $row = $this->one(
            'SELECT attempted_at FROM login_attempts WHERE email = ? AND ip = ? AND attempted_at > ?
             ORDER BY attempted_at DESC LIMIT 1 OFFSET ' . (self::MAX_FAILURES - 1),
            [$email, $ip, $this->windowStart()]
        );

        return $row === null ? 0 : max(1, (int) strtotime($row['attempted_at']) + self::WINDOW - time());
    }

    public function recordFailure(string $email, string $ip): void
    {
        $this->run('DELETE FROM login_attempts WHERE attempted_at <= ?', [$this->windowStart()]);
        $this->run(
            'INSERT INTO login_attempts (email, ip, attempted_at) VALUES (?, ?, ?)',
            [$email, $ip, $this->now()]
        );
    }

    public function clear(string $email, string $ip): void
    {
        $this->run('DELETE FROM login_attempts WHERE email = ? AND ip = ?', [$email, $ip]);
    }

    private function windowStart(): string
    {
        return date('Y-m-d H:i:s', time() - self::WINDOW);
    }
}
