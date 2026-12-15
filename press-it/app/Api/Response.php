<?php

declare(strict_types=1);

namespace App\Api;

use App\Middleware\DeprecationMiddleware;
use flight\Engine;

/**
 * Réponses JSON de l'API. Le format des erreurs dépend de la version lue dans
 * l'adresse : la v1 renvoie un simple message, la v2 un objet détaillé.
 */
class Response
{
    /** Versions publiées. */
    private const VERSIONS = [1, 2];
    private const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    public function __construct(private Engine $app)
    {
    }

    public function ok(mixed $data, int $code = 200): void
    {
        $this->stamp();
        $this->app->json($data, $code, true, 'utf-8', self::JSON_FLAGS);
    }

    public function created(mixed $data, string $location): void
    {
        $this->app->response()->header('Location', $location);
        $this->ok($data, 201);
    }

    /** Suppression réussie : aucun corps. */
    public function noContent(): never
    {
        $this->stamp();
        $this->app->halt(204);
        exit;
    }

    /** @param array<string,string> $fields erreurs par champ (v2 seulement) */
    public function error(string $message, int $status, string $code = 'ERREUR', array $fields = []): never
    {
        if ($this->version() === 2) {
            $error = ['code' => $code, 'message' => $message] + ($fields === [] ? [] : ['champs' => $fields]);
            $body = ['erreur' => $error];
        } else {
            $body = ['erreur' => $message];
        }
        $this->stamp();
        // Une erreur peut survenir avant le groupe /v1 (route inconnue, connexion) : annoncer le retrait ici aussi.
        DeprecationMiddleware::announce($this->app->response(), (string) parse_url($this->app->request()->url, PHP_URL_PATH));
        $this->app->jsonHalt($body, $status, true, 'utf-8', self::JSON_FLAGS);
        exit;
    }

    /** @param array<string,string> $errors champ => message */
    public function validation(array $errors): never
    {
        $field = (string) array_key_first($errors);
        $message = $this->version() === 2
            ? 'Les données envoyées ne sont pas valides.'
            : $field . ' : ' . ($errors[$field] ?? 'valeur non valide');
        $this->error($message, 400, 'VALIDATION', $errors);
    }

    /** En-tête X-API-Version sur toute réponse d'une version existante. */
    private function stamp(): void
    {
        if (in_array($this->version(), self::VERSIONS, true) && $this->isVersioned()) {
            $this->app->response()->setHeader('X-API-Version', (string) $this->version());
        }
    }

    private function isVersioned(): bool
    {
        return preg_match('#^/api/v\d+(/|$)#', (string) parse_url($this->app->request()->url, PHP_URL_PATH)) === 1;
    }

    /** Verbes acceptés par une adresse de l'API (null si l'adresse n'existe pas). */
    public static function allowedMethods(string $path): ?string
    {
        return match (true) {
            preg_match('#^/api/v\d+/orders$#', $path) === 1 => 'GET, POST',
            preg_match('#^/api/v\d+/orders/\d+$#', $path) === 1 => 'GET, PUT, DELETE',
            default => null,
        };
    }

    /** Version demandée (1 ou 2…), lue dans l'adresse /api/vN/… ; 1 par défaut. */
    public function version(): int
    {
        $path = (string) parse_url($this->app->request()->url, PHP_URL_PATH);

        return preg_match('#^/api/v(\d+)(/|$)#', $path, $found) === 1 ? (int) $found[1] : 1;
    }
}
