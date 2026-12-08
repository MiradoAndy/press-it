<?php

declare(strict_types=1);

namespace App\Repository;

class CategoryRepository extends SoftDeletableRepository
{
    protected const TABLE = 'categories';

    /** @return list<array<string,mixed>> */
    public function list(): array
    {
        return $this->all(
            'SELECT c.*, COUNT(p.id) AS product_count FROM categories c
             LEFT JOIN products p ON p.category_id = c.id AND p.deleted_at IS NULL
             WHERE c.deleted_at IS NULL GROUP BY c.id ORDER BY c.name'
        );
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        return $this->one('SELECT * FROM categories WHERE id = ? AND deleted_at IS NULL', [$id]);
    }

    public function nameExists(string $name, int $exceptId = 0): bool
    {
        return $this->scalar('SELECT COUNT(*) FROM categories WHERE name = ? AND id <> ?', [$name, $exceptId]) > 0;
    }

    public function create(string $name): int
    {
        return $this->insert('INSERT INTO categories (name) VALUES (?)', [$name]);
    }

    public function update(int $id, string $name): void
    {
        $this->run('UPDATE categories SET name = ? WHERE id = ?', [$name, $id]);
    }

    public function hasProducts(int $id): bool
    {
        return $this->scalar('SELECT COUNT(*) FROM products WHERE category_id = ? AND deleted_at IS NULL', [$id]) > 0;
    }
}
