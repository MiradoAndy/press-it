<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\OrderStatus;
use App\Support\ListQuery;

class OrderRepository extends SoftDeletableRepository
{
    protected const TABLE = 'orders';
    protected const LABEL = "'Dépôt n° ' || id";

    public const SORTABLE = [
        'number' => 'o.id', 'customer' => 'c.name', 'status' => 'o.status',
        'total' => 'o.total', 'date' => 'o.created_at', 'pickup' => 'o.pickup_date',
    ];

    /** En retard : date de retrait dépassée alors que le linge n'est pas prêt. Paramètre : la date du jour. */
    private const LATE_CONDITION = "status IN ('deposited', 'processing') AND pickup_date < ?";

    private const FROM = 'FROM orders o JOIN customers c ON c.id = o.customer_id';

    public function restoreBlocker(int $id): ?string
    {
        $orphan = $this->scalar(
            'SELECT COUNT(*) FROM orders o JOIN customers c ON c.id = o.customer_id
             WHERE o.id = ? AND c.deleted_at IS NOT NULL',
            [$id]
        );

        return $orphan > 0 ? "Restaurez d'abord le client de ce dépôt." : null;
    }

    /** @return array{rows: list<array<string,mixed>>, total: int, pages: int, amount: int} */
    public function search(ListQuery $query): array
    {
        [$where, $params] = $this->filters($query);
        $result = $this->paginate('o.*, c.name AS customer_name', self::FROM, $where, $params, $query);
        // Même règle que le tableau de bord : les dépôts annulés ne comptent pas.
        $result['amount'] = $this->scalar(
            'SELECT COALESCE(SUM(o.total), 0) ' . self::FROM . ' WHERE ' . implode(' AND ', $where)
            . " AND o.status <> 'cancelled'",
            $params
        );

        return $result;
    }

    /** @return array{0: list<string>, 1: list<mixed>} */
    private function filters(ListQuery $query): array
    {
        $where = ['o.deleted_at IS NULL'];
        $params = [];
        if ($query->search !== '') {
            $where[] = "(c.name LIKE ? ESCAPE '\\' OR c.phone LIKE ? ESCAPE '\\' OR o.id = ?)";
            array_push($params, $this->like($query->search), $this->like($query->search), (int) ltrim($query->search, '#'));
        }
        $conditions = [
            'from' => 'date(o.created_at) >= ?',
            'to' => 'date(o.created_at) <= ?',
        ];
        foreach ($conditions as $name => $condition) {
            if ($query->get($name) !== '') {
                $where[] = $condition;
                $params[] = $query->get($name);
            }
        }
        if ($query->get('status') !== '') {
            $statuses = OrderStatus::matching($query->get('status'));
            $where[] = 'o.status IN (' . implode(', ', array_fill(0, count($statuses), '?')) . ')';
            array_push($params, ...$statuses);
        }
        if ($query->get('late') !== '') {
            $where[] = self::LATE_CONDITION;
            $params[] = date('Y-m-d');
        }
        if ($query->get('category') !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM order_lines l JOIN products p ON p.id = l.product_id
                        WHERE l.order_id = o.id AND p.category_id = ?)';
            $params[] = (int) $query->get('category');
        }

        return [$where, $params];
    }

    /**
     * Tous les dépôts (ou une page), du plus ancien au plus récent. Sans paramètre :
     * la liste complète, comme avant l'ajout de la pagination de l'API.
     *
     * @param string|null $status un statut, ou un groupe de statuts (voir OrderStatus::GROUPS)
     * @return list<array<string,mixed>>
     */
    public function list(?string $status = null, ?int $limit = null, int $offset = 0): array
    {
        [$where, $params] = $this->statusCondition($status);
        $sql = 'SELECT o.*, c.name AS customer_name ' . self::FROM . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY o.id';
        if ($limit !== null) {
            $sql .= ' LIMIT ? OFFSET ?';
            array_push($params, $limit, $offset);
        }

        return $this->all($sql, $params);
    }

    public function count(?string $status = null): int
    {
        [$where, $params] = $this->statusCondition($status);

        return $this->scalar('SELECT COUNT(*) ' . self::FROM . ' WHERE ' . implode(' AND ', $where), $params);
    }

    /** @return array{0: list<string>, 1: list<mixed>} */
    private function statusCondition(?string $status): array
    {
        $where = ['o.deleted_at IS NULL'];
        $params = [];
        if ($status !== null && $status !== '') {
            $statuses = OrderStatus::matching($status);
            $where[] = 'o.status IN (' . implode(', ', array_fill(0, count($statuses), '?')) . ')';
            array_push($params, ...$statuses);
        }

        return [$where, $params];
    }

    public function countLate(): int
    {
        return $this->scalar(
            'SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND ' . self::LATE_CONDITION,
            [date('Y-m-d')]
        );
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        return $this->one(
            'SELECT o.*, c.name AS customer_name, c.phone AS customer_phone, c.deleted_at AS customer_deleted_at, '
            . 'u.name AS user_name '
            . self::FROM . ' JOIN users u ON u.id = o.user_id WHERE o.id = ? AND o.deleted_at IS NULL',
            [$id]
        );
    }

    /** @return list<array<string,mixed>> */
    public function lines(int $orderId): array
    {
        return $this->all(
            'SELECT l.*, p.name AS product_name FROM order_lines l
             JOIN products p ON p.id = l.product_id WHERE l.order_id = ? ORDER BY l.id',
            [$orderId]
        );
    }

    /** @return list<array<string,mixed>> */
    public function forCustomer(int $customerId): array
    {
        return $this->all(
            'SELECT * FROM orders WHERE customer_id = ? AND deleted_at IS NULL ORDER BY created_at DESC',
            [$customerId]
        );
    }

    /** @return list<array<string,mixed>> */
    public function history(int $orderId): array
    {
        return $this->all(
            'SELECT h.*, u.name AS user_name FROM order_status_history h
             JOIN users u ON u.id = h.user_id WHERE h.order_id = ? ORDER BY h.id',
            [$orderId]
        );
    }

    /** @param array<string,mixed> $data customer_id, deposit, pickup_date, lines */
    public function create(array $data, int $userId): int
    {
        return $this->transaction(function () use ($data, $userId): int {
            $id = $this->insert(
                'INSERT INTO orders (customer_id, user_id, deposit, pickup_date, created_at) VALUES (?, ?, ?, ?, ?)',
                [$data['customer_id'], $userId, $data['deposit'], $data['pickup_date'], $this->now()]
            );
            $this->replaceLines($id, $data['lines']);
            $this->addHistory($id, $userId, OrderStatus::DEPOSITED);

            return $id;
        });
    }

    /** @param array<string,mixed> $data customer_id, deposit, pickup_date, lines */
    public function update(int $id, array $data): void
    {
        $this->transaction(function () use ($id, $data): int {
            $this->run(
                'UPDATE orders SET customer_id = ?, deposit = ?, pickup_date = ? WHERE id = ?',
                [$data['customer_id'], $data['deposit'], $data['pickup_date'], $id]
            );
            $this->replaceLines($id, $data['lines']);

            return $id;
        });
    }

    public function changeStatus(int $id, string $from, string $status, int $userId): void
    {
        $this->transaction(function () use ($id, $from, $status, $userId): int {
            $this->run('UPDATE orders SET status = ? WHERE id = ?', [$status, $id]);
            $this->addHistory($id, $userId, $status, $from);

            return $id;
        });
    }

    /**
     * Remplace les lignes puis recalcule le total à partir de la base.
     *
     * @param list<array<string,int>> $lines product_id, quantity, unit_price
     */
    private function replaceLines(int $orderId, array $lines): void
    {
        $this->run('DELETE FROM order_lines WHERE order_id = ?', [$orderId]);
        foreach ($lines as $line) {
            $this->run(
                'INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)',
                [$orderId, $line['product_id'], $line['quantity'], $line['unit_price']]
            );
        }
        $this->run(
            'UPDATE orders SET total = (SELECT COALESCE(SUM(quantity * unit_price), 0)
             FROM order_lines WHERE order_id = ?) WHERE id = ?',
            [$orderId, $orderId]
        );
    }

    private function addHistory(int $orderId, int $userId, string $status, ?string $from = null): void
    {
        $this->run(
            'INSERT INTO order_status_history (order_id, user_id, old_status, status, created_at) VALUES (?, ?, ?, ?, ?)',
            [$orderId, $userId, $from, $status, $this->now()]
        );
    }

    /** @param callable(): int $work */
    private function transaction(callable $work): int
    {
        $this->db->beginTransaction();
        try {
            $result = $work();
            $this->db->commit();

            return $result;
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
