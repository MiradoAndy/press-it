<?php

declare(strict_types=1);

namespace App\Api;

use App\Repository\OrderRepository;
use App\Support\OrderValidator;
use App\Support\Web;

/**
 * Dépôts en JSON. Le déroulement (droits, validation, enregistrement) est commun
 * aux versions ; chaque version choisit seulement la forme des réponses
 * (présentateur, enveloppe) et sa liste.
 */
abstract class OrderApiController
{
    protected const VERSION = 1;

    public function __construct(
        protected Web $web,
        protected OrderRepository $orders,
        protected OrderValidator $validator,
        protected Response $response
    ) {
    }

    abstract public function index(): void;

    /**
     * @param array<string,mixed>            $order
     * @param list<array<string,mixed>>|null $lines
     * @return array<string,mixed>
     */
    abstract protected function present(array $order, ?array $lines = null): array;

    /**
     * @param array<string,mixed> $item
     * @return array<string,mixed>
     */
    protected function wrap(array $item): array
    {
        return $item;
    }

    public function show(string $id): void
    {
        $order = $this->find((int) $id);
        $this->response->ok($this->detail($order));
    }

    /** @return array<string,mixed> */
    protected function find(int $id): array
    {
        $order = $this->orders->find($id);
        if ($order === null) {
            $this->response->error('Dépôt introuvable.', 404, 'NOT_FOUND');
        }

        return $order;
    }

    /**
     * @param array<string,mixed> $order
     * @return array<string,mixed>
     */
    protected function detail(array $order): array
    {
        return $this->wrap($this->present($order, $this->orders->lines((int) $order['id'])));
    }
}
