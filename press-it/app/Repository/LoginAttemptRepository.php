<?php

declare(strict_types=1);

namespace App\Repository;

/** Après 5 échecs en 15 minutes, un e-mail est bloqué pour l'adresse IP qui essaie. */
class LoginAttemptRepository extends Repository
{
    private const MAX_FAILURES = 5;
    private const WINDOW = 900; // secondes

    public function isBlocked(string $email, string $ip): bool
    {
        return $this->scalar(
            'SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip = ? AND attempted_at > ?',
            [$email, $ip, $this->windowStart()]
        ) >= self::MAX_FAILURES;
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
