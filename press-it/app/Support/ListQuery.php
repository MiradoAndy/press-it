<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Paramètres d'une liste (recherche, filtres, tri, page), lus dans l'adresse.
 * Le tri n'accepte que les colonnes déclarées par la liste (pas d'injection SQL).
 */
final class ListQuery
{
    public const PER_PAGE = 10;

    public string $search;
    public string $sort;
    public string $direction;
    public int $page;

    /** @var array<string,string> */
    private array $params;

    /**
     * @param array<string,mixed>  $query    Paramètres GET
     * @param array<string,string> $sortable Clé publique => colonne SQL
     */
    public function __construct(array $query, private array $sortable, string $defaultSort, string $defaultDirection = 'asc')
    {
        $this->params = array_map('trim', array_filter($query, 'is_string'));
        $this->search = $this->get('q');
        $this->sort = isset($sortable[$this->get('sort')]) ? $this->get('sort') : $defaultSort;
        $direction = $this->get('dir');
        $this->direction = in_array($direction, ['asc', 'desc'], true) ? $direction : $defaultDirection;
        $this->page = max(1, (int) $this->get('page'));
    }

    public function get(string $name): string
    {
        return $this->params[$name] ?? '';
    }

    public function orderBy(): string
    {
        return $this->sortable[$this->sort] . ' ' . strtoupper($this->direction);
    }

    /**
     * Chaîne de requête qui conserve les filtres actuels.
     *
     * @param array<string,string|int> $changes
     */
    public function url(array $changes): string
    {
        return '?' . http_build_query(array_filter(
            array_merge($this->params, $changes),
            static fn ($value): bool => $value !== ''
        ));
    }

    public function sortUrl(string $column): string
    {
        $direction = $this->sort === $column && $this->direction === 'asc' ? 'desc' : 'asc';

        return $this->url(['sort' => $column, 'dir' => $direction, 'page' => 1]);
    }
}
