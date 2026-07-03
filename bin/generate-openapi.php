<?php

declare(strict_types=1);

/**
 * Generates public/docs/openapi.json from the OpenAPI attributes in src/.
 * Usage: php bin/generate-openapi.php
 */

use OpenApi\Generator;

// swagger-php still triggers 8.5 deprecation notices internally; keep our output clean.
error_reporting(E_ALL & ~E_DEPRECATED);

$projectRoot = dirname(__DIR__);
require $projectRoot . '/vendor/autoload.php';

if (!class_exists(Generator::class)) {
    fwrite(STDERR, "zircote/swagger-php is not installed (run: composer install).\n");
    exit(1);
}

$openapi = Generator::scan([$projectRoot . '/src']);

$target = $projectRoot . '/public/docs/openapi.json';
if (!is_dir(dirname($target))) {
    mkdir(dirname($target), 0o775, true);
}

file_put_contents($target, $openapi->toJson());

echo "OpenAPI spec written to {$target}\n";
