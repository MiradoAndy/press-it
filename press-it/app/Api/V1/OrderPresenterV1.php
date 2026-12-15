<?php

declare(strict_types=1);

namespace App\Api\V1;

use App\Api\OrderPresenter;

/** Format v1 : les colonnes de la base, sans les champs internes (compte employé, suppression). */
final class OrderPresenterV1 implements OrderPresenter
{
    public static function present(array $order, ?array $lines = null): array
    {
        $data = [
            'id' => (int) $order['id'],
            'customer_id' => (int) $order['customer_id'],
            'customer_name' => $order['customer_name'],
            'status' => $order['status'],
            'deposit' => (int) $order['deposit'],
            'total' => (int) $order['total'],
            'pickup_date' => $order['pickup_date'],
            'created_at' => $order['created_at'],
        ];
        if ($lines !== null) {
            $data['lines'] = array_map(static fn (array $line): array => [
                'product_id' => (int) $line['product_id'],
                'product_name' => $line['product_name'],
                'quantity' => (int) $line['quantity'],
                'unit_price' => (int) $line['unit_price'],
            ], $lines);
        }

        return $data;
    }
}
