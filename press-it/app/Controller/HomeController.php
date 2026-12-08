<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\ProductRepository;
use App\Support\Web;

/** Page d'accueil publique avec les tarifs. */
class HomeController extends Controller
{
    public function __construct(Web $web, private ProductRepository $products)
    {
        parent::__construct($web);
    }

    /** Première route d'essai : navigateur -> route -> contrôleur -> réponse. */
    public function hello(): void
    {
        $this->web->app->response()->write('Hello, press-it !');
    }

    public function index(): void
    {
        $this->render('home', ['services' => $this->products->priceList()]);
    }
}
