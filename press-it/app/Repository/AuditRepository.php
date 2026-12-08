<?php

declare(strict_types=1);

namespace App\Repository;

class AuditRepository extends Repository
{
    public function record(?int $userId, string $action, string $entity, ?int $entityId = null): void
    {
        $this->run(
            'INSERT INTO audit_logs (user_id, action, entity, entity_id, created_at) VALUES (?, ?, ?, ?, ?)',
            [$userId, $action, $entity, $entityId, $this->now()]
        );
    }

    /** @return list<array<string,mixed>> */
    public function latest(int $limit = 200): array
    {
        return $this->all(
            'SELECT a.*, u.name AS user_name FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT ' . $limit
        );
    }
}
