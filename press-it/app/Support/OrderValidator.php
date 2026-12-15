<?php

declare(strict_types=1);

namespace App\Support;

use App\Repository\CustomerRepository;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;

/**
 * Règles d'un dépôt, partagées par le formulaire web et par l'API :
 * une règle modifiée ici s'applique aux deux.
 *
 * Les prix viennent toujours de la base, jamais de l'appelant. Une ligne
 * déjà présente garde le prix figé au moment du dépôt.
 */
class OrderValidator
{
    public function __construct(
        private CustomerRepository $customers,
        private ProductRepository $products,
        private OrderRepository $orders
    ) {
    }

    /**
     * @param array<string,mixed>      $input champs reçus (formulaire ou JSON)
     * @param array<string,mixed>|null $order dépôt modifié, null pour une création
     * @return array{0: array<string,mixed>, 1: Validator}
     */
    public function validate(array $input, ?array $order): array
    {
        $checker = new Validator($input);
        $data = [
            'customer_id' => $checker->integer('customer_id', 'Le client', 1),
            'deposit' => $checker->integer('deposit', "L'acompte"),
            'pickup_date' => $checker->date('pickup_date', 'La date de retrait'),
            'lines' => [],
        ];
        if ($this->customers->find($data['customer_id']) === null) {
            $checker->addError('customer_id', 'Choisissez un client.');
        }
        $earliest = $order === null ? date('Y-m-d') : substr($order['created_at'], 0, 10);
        if ($data['pickup_date'] < $earliest) {
            $checker->addError('pickup_date', 'La date de retrait ne peut pas précéder le dépôt.');
        }

        $data['lines'] = $this->lines((array) ($input['lines'] ?? []), $order, $checker);
        $total = array_sum(array_map(static fn (array $l): int => $l['quantity'] * $l['unit_price'], $data['lines']));
        if ($data['lines'] !== [] && $data['deposit'] > $total) {
            $checker->addError('deposit', "L'acompte dépasse le total ({$total} Ar).");
        }

        return [$data, $checker];
    }

    /**
     * @param array<mixed>             $lines
     * @param array<string,mixed>|null $order
     * @return list<array{product_id: int, quantity: int, unit_price: int}>
     */
    private function lines(array $lines, ?array $order, Validator $checker): array
    {
        $prices = array_column($this->products->priceList(), 'price', 'id');
        if ($order !== null) {
            $prices = array_column($this->orders->lines((int) $order['id']), 'unit_price', 'product_id') + $prices;
        }

        $valid = [];
        foreach ($lines as $line) {
            $line = is_array($line) ? $line : [];
            $productId = (int) ($line['product_id'] ?? 0);
            if ($productId === 0) {
                continue;
            }
            $quantity = filter_var($line['quantity'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000]]);
            if ($quantity === false || !isset($prices[$productId])) {
                $checker->addError('lines', 'Chaque ligne demande un service et une quantité de 1 à 1000.');
                continue;
            }
            $valid[] = ['product_id' => $productId, 'quantity' => $quantity, 'unit_price' => (int) $prices[$productId]];
        }
        if ($valid === []) {
            $checker->addError('lines', 'Ajoutez au moins une ligne.');
        }

        return $valid;
    }
}
