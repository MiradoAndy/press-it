<?php

/**
 * Services + Dice DI wiring.
 *
 * Bootstrap (web) provides:
 *   @var \flight\Engine $app
 *   @var \App\Utils\Config      $config
 *   @var string                 $projectRoot
 *   @var string                 $ds
 *   @var string                 $nonce
 *
 * Runway 1.x also requires this file after loading config.php, with $config as
 * the raw array and no $app. Skip full wiring in that CLI context.
 */

use App\Domain\OrderStatus;
use App\Domain\Role;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use Dice\Dice;
use flight\database\SimplePdo;
use flight\debug\tracy\TracyExtensionLoader;
use flight\Engine;
use flight\Session;
use Tracy\Debugger;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

// Runway loads config.php then services.php for config:get/set. No Engine yet.
if (!isset($app) || !($app instanceof Engine) || !($config instanceof Config)) {
    return;
}

// ---------------------------------------------------------------------------
// Tracy
// ---------------------------------------------------------------------------
$logDir = $projectRoot . $ds . 'app' . $ds . 'log';
if (!is_dir($logDir)) {
    mkdir($logDir, 0775, true);
}

if ($config->isDebug()) {
    Debugger::enable(Debugger::Development);
} else {
    Debugger::enable(Debugger::Production);
}
Debugger::$logDirectory = $logDir;
Debugger::$strictMode = true;

if (Debugger::$showBar === true && PHP_SAPI !== 'cli' && class_exists(TracyExtensionLoader::class)) {
    new TracyExtensionLoader($app);
}

// ---------------------------------------------------------------------------
// Database (SimplePdo) — optional if driver is empty
// ---------------------------------------------------------------------------
$db = null;
if (DatabaseFactory::isEnabled($config)) {
    $db = DatabaseFactory::create($config);
    // Optional Flight::db() for ecosystem code; app layer should inject SimplePdo
    $app->map('db', function () use ($db) {
        return $db;
    });
}

// ---------------------------------------------------------------------------
// Twig
// ---------------------------------------------------------------------------
$viewsPath = $projectRoot . $ds . 'app' . $ds . 'views';
$twigCache = $projectRoot . $ds . 'app' . $ds . 'cache' . $ds . 'twig';
if (!is_dir($twigCache)) {
    mkdir($twigCache, 0775, true);
}

$loader = new FilesystemLoader($viewsPath);
$twig = new Environment($loader, [
    'cache' => $config->isDebug() ? false : $twigCache,
    'debug' => $config->isDebug(),
    'auto_reload' => $config->isDebug(),
]);

$twig->addGlobal('csp_nonce', $nonce);
$twig->addGlobal('app_env', $config->env());
// Always trailing slash so {{ base_url }}posts joins correctly under subpaths
$twig->addGlobal('base_url', $config->baseUrl());

// Map Flight render → Twig (single documented view path)
$app->map('render', function (string $template, array $data = []) use ($app, $twig) {
    // Allow "welcome" or "welcome.twig"
    if (substr($template, -5) !== '.twig') {
        $template .= '.twig';
    }
    $app->response()->write($twig->render($template, $data));
});

// ---------------------------------------------------------------------------
// Session (flightphp/session)
// ---------------------------------------------------------------------------
$sessionOptions = [
    'prefix' => (string) $config->get('session.prefix', 'flight_sess_'),
    'auto_commit' => true,
];
$savePath = $config->get('session.save_path');
if ($savePath !== null && $savePath !== '') {
    $sessionOptions['save_path'] = (string) $savePath;
}
// Defer session start on CLI
if (PHP_SAPI === 'cli') {
    $sessionOptions['start_session'] = false;
}
$session = new Session($sessionOptions);

// ---------------------------------------------------------------------------
// Dice + Engine substitutions (required — see Flight DI docs)
// ---------------------------------------------------------------------------
$container = new Dice();

// Critical: reuse the same Engine instance; do not construct a new one
$substitutions = [
    Engine::class => $app,
    Config::class => $config,
    Environment::class => $twig,
    Session::class => $session,
];

if ($db instanceof SimplePdo) {
    $substitutions[SimplePdo::class] = $db;
}

$container = $container->addRule('*', [
    'substitutions' => $substitutions,
]);

// Shared rules for classes resolved by name (belt + suspenders)
$container = $container->addRule(Config::class, ['shared' => true]);
$container = $container->addRule(Environment::class, ['shared' => true]);
$container = $container->addRule(Session::class, ['shared' => true]);
if ($db instanceof SimplePdo) {
    $container = $container->addRule(SimplePdo::class, ['shared' => true]);
}

$app->registerContainerHandler(function ($class, $params) use ($container) {
    return $container->create($class, $params);
});

// ---------------------------------------------------------------------------
// Aides disponibles dans toutes les vues Twig
// ---------------------------------------------------------------------------
/** @var \App\Support\Web $web */
$web = $container->create(\App\Support\Web::class);
/** @var \App\Support\Translator $translator */
$translator = $container->create(\App\Support\Translator::class);
$twig->addFilter(new TwigFilter('t', fn ($text) => $translator->translate((string) $text)));
$twig->addFunction(new TwigFunction('language', fn () => $translator->language()));
$twig->addFunction(new TwigFunction('current_user', fn () => $web->auth->user()));
$twig->addFunction(new TwigFunction('csrf_token', fn () => $web->csrf->token()));
$twig->addFunction(new TwigFunction('form_token', fn () => $web->csrf->formToken()));
$twig->addFunction(new TwigFunction('flash', fn () => $web->flash->pull()));
$twig->addFunction(new TwigFunction('list_url', fn (string $path) => $web->lists->url($path)));
$twig->addFunction(new TwigFunction('current_path', fn () => parse_url($app->request()->url, PHP_URL_PATH)));
$twig->addFilter(new TwigFilter('money', fn ($amount) => number_format((int) $amount, 0, ',', ' ') . ' Ar'));
$twig->addFilter(new TwigFilter('day', fn ($date) => $date ? date('d/m/Y', (int) strtotime((string) $date)) : ''));
$twig->addGlobal('role_labels', Role::LABELS);
$twig->addGlobal('status_labels', OrderStatus::LABELS);
$twig->addGlobal('status_groups', OrderStatus::GROUPS);

// Adresse inexistante, verbe refusé et erreur interne hors mode debug : pages sans détail technique,
// ou JSON pour les adresses de l'API (/api).
$api = new \App\Api\Response($app);
$isApi = static fn (): bool => preg_match('#^/api(/|$)#', (string) parse_url($app->request()->url, PHP_URL_PATH)) === 1;
$app->map('notFound', function () use ($web, $api, $isApi) {
    if ($isApi()) {
        $api->error('Route introuvable.', 404, 'NOT_FOUND');
    }
    $web->abort(404);
});
$app->map('methodNotFound', function (\flight\net\Route $route) use ($app, $web, $api, $isApi) {
    $allowed = \App\Api\Response::allowedMethods((string) parse_url($app->request()->url, PHP_URL_PATH))
        ?? implode(', ', $route->methods);
    $app->response()->setHeader('Allow', $allowed);
    if ($isApi()) {
        $api->error("Verbe non autorisé. Verbes acceptés : {$allowed}.", 405, 'METHOD_NOT_ALLOWED');
    }
    $web->abort(405);
});
if (!$config->isDebug()) {
    $app->map('error', function (\Throwable $error) use ($web, $api, $isApi) {
        Debugger::log($error, Debugger::EXCEPTION);
        if ($isApi()) {
            $api->error('Erreur interne.', 500, 'INTERNAL_ERROR');
        }
        $web->abort(500);
    });
}

// Helper for non-route code: $app->make(SomeClass::class)
$app->map('make', function ($class, $params = []) use ($container) {
    return $container->create($class, $params);
});
