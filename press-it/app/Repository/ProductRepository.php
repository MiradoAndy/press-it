<?php

declare(strict_types=1);

namespace App\Repository;

use App\Support\ListQuery;

class ProductRepository extends SoftDeletableRepository
{
    protected const TABLE = 'products';

    public const SORTABLE = ['name' => 'p.name', 'category' => 'c.name', 'price' => 'p.price', 'delay' => 'p.delay_days'];

    public const LOW_STOCK = 5;

    /** Un service sans stock renseigné n'est jamais en alerte. */
    private const LOW_STOCK_CONDITION = 'stock IS NOT NULL AND stock <= ' . self::LOW_STOCK;

    private const FROM = 'FROM products p JOIN categories c ON c.id = p.category_id';

    public function restoreBlocker(int $id): ?string
    {
        $orphan = $this->scalar(
            'SELECT COUNT(*) ' . self::FROM . ' WHERE p.id = ? AND c.deleted_at IS NOT NULL',
            [$id]
        );

        return $orphan > 0 ? "Restaurez d'abord la catégorie de ce service." : null;
    }

    /**
     * La catégorie est jointe dans la même requête (pas de problème N+1).
     *
     * @return array{rows: list<array<string,mixed>>, total: int, pages: int}
     */
    public function search(ListQuery $query): array
    {
        $where = ['p.deleted_at IS NULL'];
        $params = [];
        if ($query->search !== '') {
            $where[] = "p.name LIKE ? ESCAPE '\\'";
            $params[] = $this->like($query->search);
        }
        if ($query->get('category') !== '') {
            $where[] = 'p.category_id = ?';
            $params[] = (int) $query->get('category');
        }

        if ($query->get('stock') === 'low') {
            $where[] = self::LOW_STOCK_CONDITION;
        }

        return $this->paginate('p.*, c.name AS category_name', self::FROM, $where, $params, $query);
    }

    public function countLowStock(): int
    {
        return $this->scalar('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL AND ' . self::LOW_STOCK_CONDITION);
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        return $this->one(
            'SELECT p.*, c.name AS category_name ' . self::FROM . ' WHERE p.id = ? AND p.deleted_at IS NULL',
            [$id]
        );
    }

    /** @return list<array<string,mixed>> Tarifs, aussi utilisés par la saisie d'un dépôt */
    public function priceList(): array
    {
        return $this->all(
            'SELECT p.*, c.name AS category_name ' . self::FROM
            . ' WHERE p.deleted_at IS NULL ORDER BY c.name, p.name'
        );
    }

    /** @param array<string,mixed> $data category_id, name, price, delay_days, stock */
    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO products (category_id, name, price, delay_days, stock) VALUES (?, ?, ?, ?, ?)',
            [$data['category_id'], $data['name'], $data['price'], $data['delay_days'], $data['stock']]
        );
    }

    /** @param array<string,mixed> $data category_id, name, price, delay_days, stock */
    public function update(int $id, array $data): void
    {
        $this->run(
            'UPDATE products SET category_id = ?, name = ?, price = ?, delay_days = ?, stock = ? WHERE id = ?',
            [$data['category_id'], $data['name'], $data['price'], $data['delay_days'], $data['stock'], $id]
        );
    }
}
