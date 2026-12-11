<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\AuditRepository;
use App\Repository\UserRepository;
use App\Support\Web;

/** Journal des actions sensibles, réservé à l'administrateur. */
class AuditController extends Controller
{
    public function __construct(Web $web, private AuditRepository $audit, private UserRepository $users)
    {
        parent::__construct($web);
    }

    public function index(): void
    {
        $query = $this->listQuery(AuditRepository::SORTABLE, 'date', 'desc');
        $this->render('audit/index', [
            'query' => $query,
            'result' => $this->audit->search($query),
            'actions' => $this->audit->actions(),
            'users' => $this->users->list(),
        ]);
    }
}
