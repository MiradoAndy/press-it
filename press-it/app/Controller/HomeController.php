<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\NewsletterRepository;
use App\Repository\ProductRepository;
use App\Support\Validator;
use App\Support\Web;

/** Page d'accueil publique avec les tarifs. */
class HomeController extends Controller
{
    public function __construct(Web $web, private ProductRepository $products, private NewsletterRepository $newsletter)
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

    public function subscribe(): void
    {
        $input = new Validator($this->input());
        $email = $input->email('email');
        if (!$input->passes()) {
            $this->redirect('/#nouvelles', null, 'Saisissez une adresse e-mail valide.');

            return;
        }

        $this->newsletter->subscribe($email);
        $this->redirect('/#nouvelles', 'Merci, votre adresse est enregistrée.');
    }
}
