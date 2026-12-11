<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use App\Support\Validator;
use App\Support\Web;

/** Services du pressing (les « produits » du cahier des charges). */
class ProductController extends Controller
{
    public function __construct(Web $web, private ProductRepository $products, private CategoryRepository $categories)
    {
        parent::__construct($web);
    }

    public function index(): void
    {
        $query = $this->listQuery(ProductRepository::SORTABLE, 'name');
        $this->render('products/index', [
            'query' => $query,
            'result' => $this->products->search($query),
            'categories' => $this->categories->list(),
        ]);
    }

    public function show(string $id): void
    {
        $this->render('products/show', ['product' => $this->found($this->products->find((int) $id))]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function store(): void
    {
        $this->save(null);
    }

    public function edit(string $id): void
    {
        $product = $this->found($this->products->find((int) $id));
        $this->form($product, $product);
    }

    public function update(string $id): void
    {
        $this->save($this->found($this->products->find((int) $id)));
    }

    public function confirm(string $id): void
    {
        $product = $this->found($this->products->find((int) $id));
        $this->confirmDeletion(
            "Supprimer le service {$product['name']} ? Les dépôts existants le conservent.",
            "products/{$id}/delete",
            "products/{$id}"
        );
    }

    public function destroy(string $id): void
    {
        $this->found($this->products->find((int) $id));
        $this->products->delete((int) $id);
        $this->log('suppression', 'service', (int) $id);
        $this->redirect('/' . $this->web->lists->url('products'), 'Service placé dans la corbeille.');
    }

    /** @param array<string,mixed>|null $product */
    private function save(?array $product): void
    {
        $input = new Validator($this->input());
        $data = [
            'category_id' => $input->integer('category_id', 'La catégorie', 1),
            'name' => $input->text('name', 'Le nom'),
            'price' => $input->integer('price', 'Le prix'),
            'delay_days' => $input->integer('delay_days', 'Le délai', 0, 60),
            'stock' => $input->value('stock') === '' ? null : $input->integer('stock', 'Le stock'),
        ];
        if ($this->categories->find($data['category_id']) === null) {
            $input->addError('category_id', 'Choisissez une catégorie.');
        }
        if (!$input->passes()) {
            $this->form($product, $this->input(), $input->errors());

            return;
        }

        if ($product === null && !$this->web->csrf->consumeFormToken($this->input()['form_token'] ?? null)) {
            $this->redirect('/products', null, 'Ce service a déjà été enregistré.');

            return;
        }

        $id = (int) ($product['id'] ?? 0);
        if ($product === null) {
            $id = $this->products->create($data);
        } else {
            $this->products->update($id, $data);
        }
        $this->log($product === null ? 'création' : 'modification', 'service', $id);
        $this->redirect("/products/{$id}", 'Service enregistré.');
    }

    /**
     * @param array<string,mixed>|null $product
     * @param array<string,mixed>      $old
     * @param array<string,string>     $errors
     */
    private function form(?array $product, array $old = [], array $errors = []): void
    {
        $this->render('products/form', [
            'product' => $product,
            'old' => $old,
            'errors' => $errors,
            'categories' => $this->categories->list(),
        ], $errors === [] ? 200 : 422);
    }
}
