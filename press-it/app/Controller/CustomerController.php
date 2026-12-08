<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\CustomerRepository;
use App\Repository\OrderRepository;
use App\Support\Validator;
use App\Support\Web;

class CustomerController extends Controller
{
    public function __construct(Web $web, private CustomerRepository $customers, private OrderRepository $orders)
    {
        parent::__construct($web);
    }

    public function index(): void
    {
        $query = $this->listQuery(CustomerRepository::SORTABLE, 'name');
        $this->render('customers/index', ['query' => $query, 'result' => $this->customers->search($query)]);
    }

    public function show(string $id): void
    {
        $customer = $this->found($this->customers->find((int) $id));
        $this->render('customers/show', [
            'customer' => $customer,
            'orders' => $this->orders->forCustomer((int) $id),
        ]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function store(): void
    {
        [$data, $input] = $this->validate();
        if (!$this->web->csrf->consumeFormToken($this->input()['form_token'] ?? null)) {
            $this->redirect('/' . $this->web->lists->url('customers'), null, 'Ce formulaire a déjà été envoyé.');

            return;
        }
        if (!$input->passes()) {
            $this->form(null, $data, $input->errors());

            return;
        }

        $id = $this->customers->create($data);
        $this->log('création', 'client', $id);
        $this->redirect("/customers/{$id}", 'Client enregistré.');
    }

    public function edit(string $id): void
    {
        $customer = $this->found($this->customers->find((int) $id));
        $this->form($customer, $customer);
    }

    public function update(string $id): void
    {
        $customer = $this->found($this->customers->find((int) $id));
        [$data, $input] = $this->validate();
        if (!$input->passes()) {
            $this->form($customer, $data, $input->errors());

            return;
        }

        $this->customers->update((int) $id, $data);
        $this->log('modification', 'client', (int) $id);
        $this->redirect("/customers/{$id}", 'Client modifié.');
    }

    public function confirm(string $id): void
    {
        $customer = $this->found($this->customers->find((int) $id));
        $this->confirmDeletion(
            "Supprimer le client {$customer['name']} ? Ses anciens dépôts sont conservés.",
            "customers/{$id}/delete",
            "customers/{$id}"
        );
    }

    public function destroy(string $id): void
    {
        $this->found($this->customers->find((int) $id));
        if ($this->customers->hasOpenOrders((int) $id)) {
            $this->redirect("/customers/{$id}", null, 'Suppression impossible : ce client a un dépôt en cours.');

            return;
        }

        $this->customers->delete((int) $id);
        $this->log('suppression', 'client', (int) $id);
        $this->redirect('/' . $this->web->lists->url('customers'), 'Client placé dans la corbeille.');
    }

    /** @return array{0: array<string,string>, 1: Validator} */
    private function validate(): array
    {
        $input = new Validator($this->input());
        $data = [
            'name' => $input->text('name', 'Le nom'),
            'phone' => $input->phone('phone'),
            'email' => $input->email('email', false),
            'address' => $input->text('address', "L'adresse", 200, false),
        ];

        return [$data, $input];
    }

    /**
     * @param array<string,mixed>|null $customer
     * @param array<string,mixed>      $old
     * @param array<string,string>     $errors
     */
    private function form(?array $customer, array $old = [], array $errors = []): void
    {
        $this->render('customers/form', compact('customer', 'old', 'errors'), $errors === [] ? 200 : 422);
    }
}
