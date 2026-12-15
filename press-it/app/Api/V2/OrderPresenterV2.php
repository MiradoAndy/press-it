<?php

declare(strict_types=1);

namespace App\Api\V2;

use App\Api\OrderPresenter;

/**
 * Format v2 : montants en objet { valeur, devise }, dates en français
 * (date_depot, date_retrait). Les autres champs gardent le nom de la v1.
 */
final class OrderPresenterV2 implements OrderPresenter
{
    public const CURRENCY = 'MGA';

    public static function present(array $order, ?array $lines = null): array
    {
        $data = [
            'id' => (int) $order['id'],
            'customer_id' => (int) $order['customer_id'],
            'customer_name' => $order['customer_name'],
            'status' => $order['status'],
            'deposit' => self::money($order['deposit']),
            'total' => self::money($order['total']),
            'date_retrait' => $order['pickup_date'],
            'date_depot' => $order['created_at'],
        ];
        if ($lines !== null) {
            $data['lines'] = array_map(static fn (array $line): array => [
                'product_id' => (int) $line['product_id'],
                'product_name' => $line['product_name'],
                'quantity' => (int) $line['quantity'],
                'unit_price' => self::money($line['unit_price']),
            ], $lines);
        }

        return $data;
    }

    /** @return array{valeur: int, devise: string} */
    private static function money(mixed $amount): array
    {
        return ['valeur' => (int) $amount, 'devise' => self::CURRENCY];
    }
}
