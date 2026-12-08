<?php

declare(strict_types=1);

namespace App\Support;

use App\Repository\AuditRepository;
use flight\Engine;
use Twig\Environment;

/** Services communs à tous les contrôleurs et middlewares. */
class Web
{
    /** @param Engine $app */
    public function __construct(
        public Engine $app,
        public Environment $twig,
        public Auth $auth,
        public Csrf $csrf,
        public Flash $flash,
        public AuditRepository $audit,
        public ListMemory $lists
    ) {
    }

    /** Page d'erreur sans détail technique, puis arrêt de la requête. */
    public function abort(int $code): void
    {
        $this->app->halt($code, $this->twig->render('errors/error.twig', ['code' => $code]));
    }
}
