<?php

declare(strict_types=1);

namespace App\Support;

use flight\Session;

/** Derniers filtres de chaque liste, pour les retrouver en revenant d'un détail ou d'un formulaire. */
class ListMemory
{
    public const KEY = 'lists';

    public function __construct(private Session $session)
    {
    }

    /** @param string $url Adresse demandée, par exemple « /orders?status=ready » */
    public function remember(string $url): void
    {
        $lists = (array) $this->session->get(self::KEY);
        $lists[trim((string) parse_url($url, PHP_URL_PATH), '/')] = (string) parse_url($url, PHP_URL_QUERY);
        $this->session->set(self::KEY, $lists);
    }

    /** Chemin de la liste avec ses derniers filtres ; inchangé pour toute autre page. */
    public function url(string $path): string
    {
        $query = ((array) $this->session->get(self::KEY))[$path] ?? '';

        return $query === '' ? $path : $path . '?' . $query;
    }
}
