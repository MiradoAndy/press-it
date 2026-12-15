<?php

declare(strict_types=1);

namespace App\Api;

/** Transforme un dépôt de la base en objet JSON au format d'une version de l'API. */
interface OrderPresenter
{
    /**
     * @param array<string,mixed>                    $order
     * @param list<array<string,mixed>>|null         $lines null pour une liste (sans détail)
     * @return array<string,mixed>
     */
    public static function present(array $order, ?array $lines = null): array;
}
