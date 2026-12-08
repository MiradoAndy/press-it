<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\Role;
use App\Repository\AuditRepository;
use App\Repository\UserRepository;
use App\Support\Validator;
use App\Support\Web;

/** Administration des comptes et journal des actions. */
class UserController extends Controller
{
    public function __construct(Web $web, private UserRepository $users, private AuditRepository $audit)
    {
        parent::__construct($web);
    }

    public function index(): void
    {
        $this->render('users/index', ['users' => $this->users->list()]);
    }

    public function update(string $id): void
    {
        $this->found($this->users->find((int) $id));
        $input = new Validator($this->input());
        $role = $input->value('role');
        $status = $input->value('status');

        if ((int) $id === $this->web->auth->id()) {
            $this->redirect('/users', null, 'Vous ne pouvez pas modifier vos propres droits.');

            return;
        }
        if (!isset(Role::LABELS[$role]) || !in_array($status, ['pending', 'active', 'disabled'], true)) {
            $this->redirect('/users', null, 'Rôle ou statut non valide.');

            return;
        }

        $this->users->updateAccess((int) $id, $role, $status);
        $this->log("droits : {$role}, {$status}", 'compte', (int) $id);
        $this->redirect('/users', 'Compte mis à jour.');
    }

    public function journal(): void
    {
        $query = $this->listQuery(AuditRepository::SORTABLE, 'date', 'desc');
        $this->render('audit/index', ['query' => $query, 'result' => $this->audit->search($query)]);
    }
}
