<?php

declare(strict_types=1);

namespace App\Repository;

use App\Support\ListQuery;

class CustomerRepository extends SoftDeletableRepository
{
    protected const TABLE = 'customers';

    public const SORTABLE = ['name' => 'name', 'phone' => 'phone', 'date' => 'created_at'];

    /** @return array{rows: list<array<string,mixed>>, total: int, pages: int} */
    public function search(ListQuery $query): array
    {
        $where = ['deleted_at IS NULL'];
        $params = [];
        if ($query->search !== '') {
            $where[] = "(name LIKE ? ESCAPE '\\' OR phone LIKE ? ESCAPE '\\')";
            array_push($params, $this->like($query->search), $this->like($query->search));
        }

        return $this->paginate('*', 'FROM customers', $where, $params, $query);
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        return $this->one('SELECT * FROM customers WHERE id = ? AND deleted_at IS NULL', [$id]);
    }

    /** @return list<array<string,mixed>> */
    public function options(): array
    {
        return $this->all('SELECT id, name, phone FROM customers WHERE deleted_at IS NULL ORDER BY name');
    }

    /** @param array<string,string> $data name, phone, email, address */
    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO customers (name, phone, email, address, created_at) VALUES (?, ?, ?, ?, ?)',
            [$data['name'], $data['phone'], $data['email'], $data['address'], $this->now()]
        );
    }

    /** @param array<string,string> $data name, phone, email, address */
    public function update(int $id, array $data): void
    {
        $this->run(
            'UPDATE customers SET name = ?, phone = ?, email = ?, address = ? WHERE id = ?',
            [$data['name'], $data['phone'], $data['email'], $data['address'], $id]
        );
    }

    /** Un client avec un dépôt en cours ne peut pas être supprimé. */
    public function hasOpenOrders(int $id): bool
    {
        return $this->scalar(
            "SELECT COUNT(*) FROM orders WHERE customer_id = ? AND deleted_at IS NULL
             AND status NOT IN ('collected', 'cancelled')",
            [$id]
        ) > 0;
    }
}
