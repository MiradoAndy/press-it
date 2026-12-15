<?php

declare(strict_types=1);

namespace App\Api\V2;

use App\Api\OrderApiController;
use App\Domain\OrderStatus;

/** Version 2 : réponses enveloppées { data, meta }, liste paginée et filtrable par statut. */
class OrderControllerV2 extends OrderApiController
{
    protected const VERSION = 2;
    private const DEFAULT_LIMIT = 10;
    private const MAX_LIMIT = 100;

    public function index(): void
    {
        $query = $this->web->app->request()->query->getData();
        $status = is_string($query['statut'] ?? null) ? trim($query['statut']) : '';
        if ($status !== '' && !isset(OrderStatus::LABELS[$status]) && !isset(OrderStatus::GROUPS[$status])) {
            $this->response->validation([
                'statut' => 'Valeurs possibles : ' . implode(', ', array_merge(array_keys(OrderStatus::LABELS), array_keys(OrderStatus::GROUPS))) . '.',
            ]);
        }
        $page = max(1, (int) ($query['page'] ?? 1));
        $limit = min(self::MAX_LIMIT, max(1, (int) ($query['limite'] ?? self::DEFAULT_LIMIT)));
        $filter = $status === '' ? null : $status;

        $total = $this->orders->count($filter);
        $this->response->ok([
            'data' => array_map(
                fn (array $order): array => $this->present($order),
                $this->orders->list($filter, $limit, ($page - 1) * $limit)
            ),
            'meta' => ['page' => $page, 'limite' => $limit, 'total' => $total, 'pages' => max(1, (int) ceil($total / $limit))],
        ]);
    }

    protected function present(array $order, ?array $lines = null): array
    {
        return OrderPresenterV2::present($order, $lines);
    }

    protected function wrap(array $item): array
    {
        return ['data' => $item];
    }
}
