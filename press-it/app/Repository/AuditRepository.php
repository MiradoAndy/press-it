<?php

declare(strict_types=1);

namespace App\Repository;

use App\Support\ListQuery;

class AuditRepository extends Repository
{
    public const SORTABLE = ['date' => 'a.id'];

    public function record(?int $userId, string $action, string $entity, ?int $entityId = null): void
    {
        $this->run(
            'INSERT INTO audit_logs (user_id, action, entity, entity_id, created_at) VALUES (?, ?, ?, ?, ?)',
            [$userId, $action, $entity, $entityId, $this->now()]
        );
    }

    /** @return array{rows: list<array<string,mixed>>, total: int, pages: int} */
    public function search(ListQuery $query): array
    {
        // Paramètre de l'adresse => condition SQL.
        $filters = [
            'action' => 'a.action = ?',
            'user' => 'a.user_id = ?',
            'from' => 'date(a.created_at) >= ?',
            'to' => 'date(a.created_at) <= ?',
        ];
        $where = [];
        $params = [];
        foreach ($filters as $name => $condition) {
            if ($query->get($name) !== '') {
                $where[] = $condition;
                $params[] = $query->get($name);
            }
        }

        return $this->paginate(
            'a.*, u.name AS user_name',
            'FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id',
            $where,
            $params,
            $query
        );
    }

    /** @return list<string> Actions présentes dans le journal, pour le filtre */
    public function actions(): array
    {
        return array_column($this->all('SELECT DISTINCT action FROM audit_logs ORDER BY action'), 'action');
    }
}
