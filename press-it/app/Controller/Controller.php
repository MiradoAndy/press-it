<?php

declare(strict_types=1);

namespace App\Controller;

use App\Support\ListQuery;
use App\Support\Web;

/** Raccourcis partagés par les contrôleurs. */
abstract class Controller
{
    public function __construct(protected Web $web)
    {
    }

    /** @param array<string,mixed> $data */
    protected function render(string $view, array $data = [], int $status = 200): void
    {
        $this->web->app->response()->status($status);
        $this->web->app->response()->write($this->web->twig->render($view . '.twig', $data));
    }

    /** Redirige après une action (évite le renvoi du formulaire au rafraîchissement). */
    protected function redirect(string $path, ?string $success = null, ?string $error = null): void
    {
        if ($success !== null) {
            $this->web->flash->success($success);
        }
        if ($error !== null) {
            $this->web->flash->error($error);
        }
        $this->web->app->redirect($path);
    }

    /** @return array<string,mixed> Champs envoyés en POST */
    protected function input(): array
    {
        return $this->web->app->request()->data->getData();
    }

    /** @return array<string,mixed> Paramètres de l'adresse */
    protected function query(): array
    {
        return $this->web->app->request()->query->getData();
    }

    /** @param array<string,string> $sortable */
    protected function listQuery(array $sortable, string $sort, string $direction = 'asc'): ListQuery
    {
        $this->web->lists->remember($this->web->app->request()->url);

        return new ListQuery($this->query(), $sortable, $sort, $direction);
    }

    /**
     * @param array<string,mixed>|null $record
     * @return array<string,mixed> La ligne demandée, sinon page 404
     */
    protected function found(?array $record): array
    {
        if ($record === null) {
            $this->web->abort(404);
        }

        return (array) $record;
    }

    protected function confirmDeletion(string $message, string $action, string $cancel): void
    {
        $this->render('partials/confirm', compact('message', 'action', 'cancel'));
    }

    protected function log(string $action, string $entity, ?int $id = null): void
    {
        $this->web->audit->record($this->web->auth->id() ?: null, $action, $entity, $id);
    }
}
