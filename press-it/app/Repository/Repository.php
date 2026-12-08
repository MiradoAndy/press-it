<?php

declare(strict_types=1);

namespace App\Repository;

use App\Support\ListQuery;
use flight\database\SimplePdo;

/** Accès SQL commun : toutes les valeurs passent par des requêtes préparées. */
abstract class Repository
{
    public function __construct(protected SimplePdo $db)
    {
    }

    /**
     * @param array<int,mixed> $params
     * @return list<array<string,mixed>>
     */
    protected function all(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * @param array<int,mixed> $params
     * @return array<string,mixed>|null
     */
    protected function one(string $sql, array $params = []): ?array
    {
        return $this->all($sql, $params)[0] ?? null;
    }

    /** @param array<int,mixed> $params */
    protected function scalar(string $sql, array $params = []): int
    {
        return (int) $this->run($sql, $params)->fetchColumn();
    }

    /** @param array<int,mixed> $params */
    protected function run(string $sql, array $params = []): \PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return $statement;
    }

    /** @param array<int,mixed> $params */
    protected function insert(string $sql, array $params): int
    {
        $this->run($sql, $params);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Pagination côté serveur.
     *
     * @param list<string> $where
     * @param list<mixed>  $params
     * @return array{rows: list<array<string,mixed>>, total: int, pages: int}
     */
    protected function paginate(string $select, string $from, array $where, array $params, ListQuery $query): array
    {
        $condition = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $total = $this->scalar("SELECT COUNT(*) {$from}{$condition}", $params);
        $offset = ($query->page - 1) * ListQuery::PER_PAGE;

        return [
            'rows' => $this->all(
                "SELECT {$select} {$from}{$condition} ORDER BY {$query->orderBy()} LIMIT "
                . ListQuery::PER_PAGE . " OFFSET {$offset}",
                $params
            ),
            'total' => $total,
            'pages' => max(1, (int) ceil($total / ListQuery::PER_PAGE)),
        ];
    }

    protected function like(string $search): string
    {
        return '%' . addcslashes($search, '%_\\') . '%';
    }

    protected function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}
