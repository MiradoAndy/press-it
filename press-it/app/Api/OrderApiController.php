<?php

declare(strict_types=1);

namespace App\Api;

use App\Domain\OrderStatus;
use App\Repository\OrderRepository;
use App\Support\OrderValidator;
use App\Support\Validator;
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

    public function store(): void
    {
        [$data, $check] = $this->validator->validate($this->body(), null);
        if (!$check->passes()) {
            $this->response->validation($check->errors());
        }

        $id = $this->orders->create($data, $this->web->auth->id());
        $this->log('création', $id);
        $this->response->created($this->detail($this->find($id)), '/api/v' . static::VERSION . "/orders/{$id}");
    }

    public function update(string $id): void
    {
        $order = $this->find((int) $id);
        if (!$this->canModify($order)) {
            $this->response->error('Ce dépôt appartient à un autre employé.', 403, 'FORBIDDEN');
        }
        $input = $this->body();
        // Un dépôt prêt, retiré ou annulé n'accepte plus que { "status": "..." }.
        $changesData = array_keys($input) !== ['status'];
        if ($changesData && !OrderStatus::isEditable($order['status'])) {
            $this->response->error('Ce dépôt n\'est plus modifiable : seul son statut peut changer.', 403, 'NOT_EDITABLE');
        }

        $data = null;
        if ($changesData) {
            [$data, $check] = $this->validator->validate($input, $order);
            if (!$check->passes()) {
                $this->response->validation($check->errors());
            }
        }
        $status = $this->newStatus($order, $input);

        if ($data !== null) {
            $this->orders->update((int) $id, $data);
            $this->log('modification', (int) $id);
        }
        if ($status !== null) {
            $this->orders->changeStatus((int) $id, $order['status'], $status, $this->web->auth->id());
            $this->log('statut ' . OrderStatus::LABELS[$status], (int) $id);
        }
        $this->response->ok($this->detail($this->find((int) $id)));
    }

    public function destroy(string $id): void
    {
        $this->find((int) $id);
        if (!$this->web->auth->isManagement()) {
            $this->response->error('Seule la gestion peut supprimer un dépôt.', 403, 'FORBIDDEN');
        }
        $this->orders->delete((int) $id);
        $this->log('suppression', (int) $id);
        $this->response->noContent();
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

    /**
     * Statut demandé, s'il change et si la transition est permise (mêmes règles que le web).
     *
     * @param array<string,mixed> $order
     * @param array<string,mixed> $input
     */
    private function newStatus(array $order, array $input): ?string
    {
        if (!isset($input['status'])) {
            return null;
        }
        $status = (new Validator($input))->value('status');
        if (!isset(OrderStatus::LABELS[$status])) {
            $this->response->validation(['status' => 'Statut inconnu : ' . implode(', ', array_keys(OrderStatus::LABELS)) . '.']);
        }
        if ($status === $order['status']) {
            return null;
        }
        if (in_array($status, OrderStatus::transitions($order['status'], $this->web->auth->isManagement()), true)) {
            return $status;
        }
        if (in_array($status, OrderStatus::transitions($order['status'], true), true)) {
            $this->response->error('Seule la gestion peut annuler un dépôt.', 403, 'FORBIDDEN');
        }
        $this->response->validation(['status' => "Passage de « {$order['status']} » à « {$status} » non autorisé."]);
    }

    /** @return array<string,mixed> Corps JSON de la requête */
    private function body(): array
    {
        $data = json_decode($this->web->app->request()->getBody(), true);
        if (!is_array($data) || ($data !== [] && array_is_list($data))) {
            $this->response->error('Corps JSON invalide : un objet est attendu.', 400, 'INVALID_JSON');
        }

        return $data;
    }

    /** @param array<string,mixed> $order */
    private function canModify(array $order): bool
    {
        return $this->web->auth->isManagement() || (int) $order['user_id'] === $this->web->auth->id();
    }

    private function log(string $action, int $id): void
    {
        $this->web->audit->record($this->web->auth->id() ?: null, $action, 'dépôt', $id);
    }
}
