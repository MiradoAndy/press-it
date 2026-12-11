<?php

declare(strict_types=1);

namespace App\Repository;

/** Suppression logique (deleted_at), restauration et suppression définitive. */
abstract class SoftDeletableRepository extends Repository
{
    /** Nom de la table, fixé par la classe fille. */
    protected const TABLE = '';

    /** Expression SQL affichée dans la corbeille. */
    protected const LABEL = 'name';

    public function delete(int $id): void
    {
        $this->run('UPDATE ' . static::TABLE . ' SET deleted_at = ? WHERE id = ?', [$this->now(), $id]);
    }

    /** Raison qui empêche la restauration, ou null si elle est possible. */
    public function restoreBlocker(int $id): ?string
    {
        return null;
    }

    public function restore(int $id): void
    {
        $this->run('UPDATE ' . static::TABLE . ' SET deleted_at = NULL WHERE id = ?', [$id]);
    }

    /** @return bool false si d'autres données référencent encore la ligne */
    public function purge(int $id): bool
    {
        try {
            $this->run('DELETE FROM ' . static::TABLE . ' WHERE id = ? AND deleted_at IS NOT NULL', [$id]);
        } catch (\PDOException) {
            return false;
        }

        return true;
    }

    /** @return list<array<string,mixed>> */
    public function trashed(): array
    {
        return $this->all(
            'SELECT id, ' . static::LABEL . ' AS label, deleted_at FROM ' . static::TABLE
            . ' WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'
        );
    }
}
