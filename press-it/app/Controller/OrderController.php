<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\OrderStatus;
use App\Repository\CategoryRepository;
use App\Repository\CustomerRepository;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Support\Validator;
use App\Support\Web;

/**
 * Dépôts de linge. Un employé consulte tous les dépôts mais ne modifie
 * que les siens ; la gestion peut tout modifier, annuler et supprimer.
 */
class OrderController extends Controller
{
    public function __construct(
        Web $web,
        private OrderRepository $orders,
        private CustomerRepository $customers,
        private ProductRepository $products,
        private CategoryRepository $categories
    ) {
        parent::__construct($web);
    }

    public function index(): void
    {
        $query = $this->listQuery(OrderRepository::SORTABLE, 'date', 'desc');
        $this->render('orders/index', [
            'query' => $query,
            'result' => $this->orders->search($query),
            'categories' => $this->categories->list(),
        ]);
    }

    public function show(string $id): void
    {
        $order = $this->found($this->orders->find((int) $id));
        $this->render('orders/show', [
            'order' => $order,
            'lines' => $this->orders->lines((int) $id),
            'history' => $this->orders->history((int) $id),
            'canModify' => $this->canModify($order),
            'editable' => OrderStatus::isEditable($order['status']),
            'transitions' => OrderStatus::transitions($order['status'], $this->web->auth->isManagement()),
        ]);
    }

    public function create(): void
    {
        $this->form(null, [
            'customer_id' => $this->query()['customer'] ?? '',
            'deposit' => 0,
            'pickup_date' => date('Y-m-d', strtotime('+2 days')),
        ]);
    }

    public function store(): void
    {
        [$data, $input] = $this->validate(null);
        if (!$input->passes()) {
            $this->form(null, $this->input(), $input->errors());

            return;
        }
        if (!$this->web->csrf->consumeFormToken($this->input()['form_token'] ?? null)) {
            $this->redirect('/' . $this->web->lists->url('orders'), null, 'Ce dépôt a déjà été enregistré.');

            return;
        }

        $id = $this->orders->create($data, $this->web->auth->id());
        $this->log('création', 'dépôt', $id);
        $this->redirect("/orders/{$id}", "Dépôt n° {$id} enregistré.");
    }

    public function edit(string $id): void
    {
        $order = $this->editableOrder((int) $id);
        $this->form($order, $order + ['lines' => $this->orders->lines((int) $id)]);
    }

    public function update(string $id): void
    {
        $order = $this->editableOrder((int) $id);
        [$data, $input] = $this->validate($order);
        if (!$input->passes()) {
            $this->form($order, $this->input(), $input->errors());

            return;
        }

        $this->orders->update((int) $id, $data);
        $this->log('modification', 'dépôt', (int) $id);
        $this->redirect("/orders/{$id}", 'Dépôt modifié.');
    }

    public function changeStatus(string $id): void
    {
        $order = $this->modifiableOrder((int) $id);
        $status = (new Validator($this->input()))->value('status');
        if (!in_array($status, OrderStatus::transitions($order['status'], $this->web->auth->isManagement()), true)) {
            $this->web->abort(403);
        }

        $this->orders->changeStatus((int) $id, $order['status'], $status, $this->web->auth->id());
        $this->log('statut ' . OrderStatus::LABELS[$status], 'dépôt', (int) $id);
        $this->redirect("/orders/{$id}", 'Statut mis à jour : ' . OrderStatus::LABELS[$status] . '.');
    }

    public function confirm(string $id): void
    {
        $this->found($this->orders->find((int) $id));
        $this->confirmDeletion("Supprimer le dépôt n° {$id} et ses lignes ?", "orders/{$id}/delete", "orders/{$id}");
    }

    public function destroy(string $id): void
    {
        $this->found($this->orders->find((int) $id));
        $this->orders->delete((int) $id);
        $this->log('suppression', 'dépôt', (int) $id);
        $this->redirect('/' . $this->web->lists->url('orders'), 'Dépôt placé dans la corbeille.');
    }

    /** @param array<string,mixed> $order */
    private function canModify(array $order): bool
    {
        return $this->web->auth->isManagement() || (int) $order['user_id'] === $this->web->auth->id();
    }

    /** @return array<string,mixed> */
    private function modifiableOrder(int $id): array
    {
        $order = $this->found($this->orders->find($id));
        if (!$this->canModify($order)) {
            $this->web->abort(403);
        }

        return $order;
    }

    /** @return array<string,mixed> */
    private function editableOrder(int $id): array
    {
        $order = $this->modifiableOrder($id);
        if (!OrderStatus::isEditable($order['status'])) {
            $this->web->abort(403);
        }

        return $order;
    }

    /**
     * Les prix viennent toujours de la base, jamais du formulaire. Une ligne
     * déjà présente garde le prix figé au moment du dépôt.
     *
     * @param array<string,mixed>|null $order
     * @return array{0: array<string,mixed>, 1: Validator}
     */
    private function validate(?array $order): array
    {
        $input = new Validator($this->input());
        $data = [
            'customer_id' => $input->integer('customer_id', 'Le client', 1),
            'deposit' => $input->integer('deposit', "L'acompte"),
            'pickup_date' => $input->date('pickup_date', 'La date de retrait'),
            'lines' => [],
        ];
        if ($this->customers->find($data['customer_id']) === null) {
            $input->addError('customer_id', 'Choisissez un client.');
        }
        $earliest = $order === null ? date('Y-m-d') : substr($order['created_at'], 0, 10);
        if ($data['pickup_date'] < $earliest) {
            $input->addError('pickup_date', 'La date de retrait ne peut pas précéder le dépôt.');
        }

        $prices = array_column($this->products->priceList(), 'price', 'id');
        if ($order !== null) {
            $prices = array_column($this->orders->lines((int) $order['id']), 'unit_price', 'product_id') + $prices;
        }
        foreach ((array) ($this->input()['lines'] ?? []) as $line) {
            $productId = (int) ($line['product_id'] ?? 0);
            if ($productId === 0) {
                continue;
            }
            $quantity = filter_var($line['quantity'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000]]);
            if ($quantity === false || !isset($prices[$productId])) {
                $input->addError('lines', 'Chaque ligne demande un service et une quantité de 1 à 1000.');
                continue;
            }
            $data['lines'][] = ['product_id' => $productId, 'quantity' => $quantity, 'unit_price' => (int) $prices[$productId]];
        }
        if ($data['lines'] === []) {
            $input->addError('lines', 'Ajoutez au moins une ligne.');
        }
        $total = array_sum(array_map(static fn (array $l): int => $l['quantity'] * $l['unit_price'], $data['lines']));
        if ($data['lines'] !== [] && $data['deposit'] > $total) {
            $input->addError('deposit', "L'acompte dépasse le total ({$total} Ar).");
        }

        return [$data, $input];
    }

    /**
     * @param array<string,mixed>|null $order
     * @param array<string,mixed>      $old
     * @param array<string,string>     $errors
     */
    private function form(?array $order, array $old, array $errors = []): void
    {
        $this->render('orders/form', [
            'order' => $order,
            'old' => $old,
            'errors' => $errors,
            'customers' => $this->customers->options(),
            'products' => $this->products->priceList(),
        ], $errors === [] ? 200 : 422);
    }
}
