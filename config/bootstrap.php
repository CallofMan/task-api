<?php

declare(strict_types=1);

use App\Database\ConnectionFactory;
use App\Database\Schema;
use App\Http\ErrorHandler;
use Dotenv\Dotenv;
use Slim\App;
use Slim\Factory\AppFactory;
use Slim\Handlers\Strategies\RequestResponseArgs;

/**
 * Compose the whole application: environment, container, Slim app, middleware and routes.
 * Returns a ready-to-run Slim App instance.
 */
return static function (string $projectRoot): App {
    // 1. Load environment variables (.env is optional — real env vars win in production/Docker).
    if (is_file($projectRoot . '/.env')) {
        Dotenv::createImmutable($projectRoot)->safeLoad();
    }

    // 2. Resolve settings and build the DI container.
    $settings = (require $projectRoot . '/config/settings.php')();
    $container = (require $projectRoot . '/config/container.php')($settings, $projectRoot);

    // 3. Ensure schema exists (lightweight auto-migration for this take-home).
    Schema::migrate($container->get(PDO::class));

    // 4. Build the Slim application on top of the container.
    AppFactory::setContainer($container);
    $app = AppFactory::create();

    // Pass route placeholders (e.g. {id}) to controllers as individual arguments.
    $app->getRouteCollector()->setDefaultInvocationStrategy(new RequestResponseArgs());

    $app->addRoutingMiddleware();
    $app->addBodyParsingMiddleware();

    // 5. Register routes.
    (require $projectRoot . '/config/routes.php')($app);

    // 6. Centralised JSON error handling.
    $debug = (bool) ($settings['debug'] ?? false);
    $errorMiddleware = $app->addErrorMiddleware($debug, true, true);
    $errorMiddleware->setDefaultErrorHandler(
        new ErrorHandler($app->getResponseFactory(), $debug)
    );

    return $app;
};
