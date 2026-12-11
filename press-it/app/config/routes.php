<?php

/**
 * Point d'entrée des routes : un fichier par fonctionnalité dans routes/.
 * Chaque fichier reçoit $router et les groupes de droits ci-dessous.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 */

use App\Domain\Role;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RoleMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\VerifiedEmailMiddleware;
use App\Support\Web;
use flight\net\Router;

/** @var Web $web */
$web = $app->make(Web::class); // @phpstan-ignore-line (méthode ajoutée par services.php)

$verified = new VerifiedEmailMiddleware($web);

// $account : tout compte connecté. Les trois autres groupes exigent aussi une adresse vérifiée.
$account = [new RoleMiddleware($web, Role::EMPLOYEE, Role::MANAGER, Role::ADMIN)];
$staff = [...$account, $verified];
$management = [new RoleMiddleware($web, ...Role::MANAGEMENT), $verified];
$adminOnly = [new RoleMiddleware($web, Role::ADMIN), $verified];

// Les variables sont utilisées par les fichiers inclus.
// @phpstan-ignore-next-line
$router->group('', function (Router $router) use ($account, $staff, $management, $adminOnly) {
    foreach (glob(__DIR__ . '/routes/*.php') ?: [] as $file) {
        require $file;
    }
}, [SecurityHeadersMiddleware::class, CsrfMiddleware::class]);
