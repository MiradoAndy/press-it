<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use App\Support\Validator;
use App\Support\Web;

class CategoryController extends Controller
{
    public function __construct(Web $web, private CategoryRepository $categories, private ProductRepository $products)
    {
        parent::__construct($web);
    }

    public function index(): void
    {
        $this->render('categories/index', ['categories' => $this->categories->list()]);
    }

    public function show(string $id): void
    {
        $category = $this->found($this->categories->find((int) $id));
        $products = array_filter(
            $this->products->priceList(),
            static fn (array $product): bool => (int) $product['category_id'] === (int) $id
        );
        $this->render('categories/show', compact('category', 'products'));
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
        $category = $this->found($this->categories->find((int) $id));
        $this->form($category, $category);
    }

    public function update(string $id): void
    {
        $this->save($this->found($this->categories->find((int) $id)));
    }

    public function confirm(string $id): void
    {
        $category = $this->found($this->categories->find((int) $id));
        $this->confirmDeletion("Supprimer la catégorie {$category['name']} ?", "categories/{$id}/delete", 'categories');
    }

    public function destroy(string $id): void
    {
        $this->found($this->categories->find((int) $id));
        if ($this->categories->hasProducts((int) $id)) {
            $this->redirect('/categories', null, 'Suppression impossible : des services utilisent cette catégorie.');

            return;
        }

        $this->categories->delete((int) $id);
        $this->log('suppression', 'catégorie', (int) $id);
        $this->redirect('/categories', 'Catégorie placée dans la corbeille.');
    }

    /** @param array<string,mixed>|null $category */
    private function save(?array $category): void
    {
        $id = (int) ($category['id'] ?? 0);
        $input = new Validator($this->input());
        $name = $input->text('name', 'Le nom', 60);
        if ($this->categories->nameExists($name, $id)) {
            $input->addError('name', 'Ce nom existe déjà (vérifiez aussi la corbeille).');
        }
        if (!$input->passes()) {
            $this->form($category, ['name' => $name], $input->errors());

            return;
        }

        if ($category === null && !$this->web->csrf->consumeFormToken($this->input()['form_token'] ?? null)) {
            $this->redirect('/categories', null, 'Cette catégorie a déjà été enregistrée.');

            return;
        }

        if ($category === null) {
            $id = $this->categories->create($name);
        } else {
            $this->categories->update($id, $name);
        }
        $this->log($category === null ? 'création' : 'modification', 'catégorie', $id);
        $this->redirect('/categories', 'Catégorie enregistrée.');
    }

    /**
     * @param array<string,mixed>|null $category
     * @param array<string,mixed>      $old
     * @param array<string,string>     $errors
     */
    private function form(?array $category, array $old = [], array $errors = []): void
    {
        $this->render('categories/form', compact('category', 'old', 'errors'), $errors === [] ? 200 : 422);
    }
}
