<?php

declare(strict_types=1);

namespace App\Support;

use App\Domain\Role;
use App\Repository\UserRepository;
use flight\Session;

/**
 * Utilisateur connecté. Le compte est relu en base à chaque requête :
 * une désactivation ou un changement de rôle prend effet immédiatement.
 */
class Auth
{
    public function __construct(private Session $session, private UserRepository $users)
    {
    }

    /** @return array<string,mixed>|null */
    public function user(): ?array
    {
        $id = $this->session->get('user_id');
        if ($id === null) {
            return null;
        }
        $user = $this->users->find((int) $id);

        return $user !== null && $user['status'] === 'active' ? $user : null;
    }

    public function id(): int
    {
        return (int) ($this->user()['id'] ?? 0);
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->user()['role'] ?? null, $roles, true);
    }

    public function isManagement(): bool
    {
        return $this->hasRole(...Role::MANAGEMENT);
    }

    public function login(int $userId): void
    {
        // Nouvel identifiant de session : empêche la fixation de session.
        $this->session->regenerate(true);
        $this->session->set('user_id', $userId);
    }

    public function logout(): void
    {
        $this->session->delete('user_id');
        $this->session->delete(ListMemory::KEY);
        $this->session->regenerate(true);
    }
}
