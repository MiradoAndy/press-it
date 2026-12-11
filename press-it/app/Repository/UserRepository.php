<?php

declare(strict_types=1);

namespace App\Repository;

class UserRepository extends Repository
{
    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        return $this->one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    /** @return array<string,mixed>|null */
    public function findByEmail(string $email): ?array
    {
        return $this->one('SELECT * FROM users WHERE email = ?', [$email]);
    }

    /** @return list<array<string,mixed>> */
    public function list(): array
    {
        return $this->all("SELECT * FROM users ORDER BY status = 'pending' DESC, name");
    }

    /** Un nouveau compte est un employé en attente de validation. */
    public function register(string $name, string $email, string $password): int
    {
        return $this->insert(
            'INSERT INTO users (name, email, password_hash, created_at) VALUES (?, ?, ?, ?)',
            [$name, $email, password_hash($password, PASSWORD_DEFAULT), $this->now()]
        );
    }

    public function updateName(int $id, string $name): void
    {
        $this->run('UPDATE users SET name = ? WHERE id = ?', [$name, $id]);
    }

    /** L'adresse n'est enregistrée sur le compte qu'une fois confirmée. */
    public function confirmEmail(int $id, string $email): void
    {
        $this->run('UPDATE users SET email = ?, email_verified_at = ? WHERE id = ?', [$email, $this->now(), $id]);
    }

    public function updatePassword(int $id, string $password): void
    {
        $this->run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public function updateAccess(int $id, string $role, string $status): void
    {
        $this->run('UPDATE users SET role = ?, status = ? WHERE id = ?', [$role, $status, $id]);
    }

    /** Seule l'empreinte du jeton est stockée ; il expire après une heure. */
    public function createResetToken(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        $this->consumeResetTokens($userId);
        $this->run(
            'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)',
            [$userId, hash('sha256', $token), date('Y-m-d H:i:s', time() + 3600)]
        );

        return $token;
    }

    public function userIdForResetToken(string $token): ?int
    {
        $row = $this->one(
            'SELECT user_id FROM password_resets WHERE token_hash = ? AND expires_at > ?',
            [hash('sha256', $token), $this->now()]
        );

        return $row === null ? null : (int) $row['user_id'];
    }

    public function consumeResetTokens(int $userId): void
    {
        $this->run('DELETE FROM password_resets WHERE user_id = ?', [$userId]);
    }
}
