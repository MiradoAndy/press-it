<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\CustomerRepository;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\SoftDeletableRepository;
use App\Support\Web;

/** Corbeille : restauration (gestion) et suppression définitive (administrateur). */
class TrashController extends Controller
{
    /** @var array<string,array{0:string,1:SoftDeletableRepository}> */
    private array $types;

    public function __construct(
        Web $web,
        CustomerRepository $customers,
        CategoryRepository $categories,
        ProductRepository $products,
        OrderRepository $orders
    ) {
        parent::__construct($web);
        $this->types = [
            'customers' => ['Clients', $customers],
            'categories' => ['Catégories', $categories],
            'products' => ['Services', $products],
            'orders' => ['Dépôts', $orders],
        ];
    }

    public function index(): void
    {
        $groups = [];
        foreach ($this->types as $type => [$title, $repository]) {
            $groups[$type] = ['title' => $title, 'items' => $repository->trashed()];
        }
        $this->render('trash/index', ['groups' => $groups]);
    }

    public function restore(string $type, string $id): void
    {
        $repository = $this->repository($type);
        $blocker = $repository->restoreBlocker((int) $id);
        if ($blocker !== null) {
            $this->redirect('/trash', null, $blocker);

            return;
        }
        $repository->restore((int) $id);
        $this->log('restauration', $type, (int) $id);
        $this->redirect('/trash', 'Élément restauré.');
    }

    public function confirm(string $type, string $id): void
    {
        $this->repository($type);
        $this->confirmDeletion('Supprimer définitivement ? Cette action est irréversible.', "trash/{$type}/{$id}/purge", 'trash');
    }

    public function purge(string $type, string $id): void
    {
        if (!$this->repository($type)->purge((int) $id)) {
            $this->redirect('/trash', null, "Impossible : d'autres données font encore référence à cet élément.");

            return;
        }
        $this->log('suppression définitive', $type, (int) $id);
        $this->redirect('/trash', 'Élément supprimé définitivement.');
    }

    private function repository(string $type): SoftDeletableRepository
    {
        if (!isset($this->types[$type])) {
            $this->web->abort(404);
        }

        return $this->types[$type][1];
    }
}
