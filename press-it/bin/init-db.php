<?php

/**
 * Recrée la base à partir de database/schema.sql et database/seed.sql.
 * Usage : composer db   (efface toutes les données existantes)
 */

declare(strict_types=1);

use App\Utils\Config;
use App\Utils\DatabaseFactory;
use App\Utils\Env;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

Env::load($root . '/.env');
$config = new Config(Config::mergeEnv(require $root . '/app/config/config.php', $_ENV));
date_default_timezone_set((string) $config->get('app.timezone', 'UTC'));

$db = DatabaseFactory::create($config);
foreach (['schema.sql', 'seed.sql'] as $file) {
    $db->exec((string) file_get_contents($root . '/database/' . $file));
    echo "OK : {$file}" . PHP_EOL;
}
