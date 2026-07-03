<?php

declare(strict_types=1);

use Slim\App;

$projectRoot = dirname(__DIR__);

require $projectRoot . '/vendor/autoload.php';

/** @var App $app */
$app = (require $projectRoot . '/config/bootstrap.php')($projectRoot);

$app->run();
