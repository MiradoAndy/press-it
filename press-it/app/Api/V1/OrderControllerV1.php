<?php

declare(strict_types=1);

namespace App\Api\V1;

use App\Api\OrderApiController;

/** Version 1 : la liste complète, sans enveloppe ni pagination. */
class OrderControllerV1 extends OrderApiController
{
    protected const VERSION = 1;

    public function index(): void
    {
        $this->response->ok(array_map(
            fn (array $order): array => $this->present($order),
            $this->orders->list()
        ));
    }

    protected function present(array $order, ?array $lines = null): array
    {
        return OrderPresenterV1::present($order, $lines);
    }
}
