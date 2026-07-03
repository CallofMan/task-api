<?php

declare(strict_types=1);

use App\Http\Controller\TaskController;
use Slim\App;

/**
 * Register application routes.
 */
return static function (App $app): void {
    $app->group('/api', function ($group): void {
        $group->get('/tasks', [TaskController::class, 'index']);
        $group->post('/tasks', [TaskController::class, 'store']);
        $group->get('/tasks/{id:[0-9]+}', [TaskController::class, 'show']);
        $group->put('/tasks/{id:[0-9]+}', [TaskController::class, 'update']);
        $group->delete('/tasks/{id:[0-9]+}', [TaskController::class, 'destroy']);
    });

    // Simple health check.
    $app->get('/health', function ($request, $response) {
        $response->getBody()->write(json_encode(['status' => 'ok']));

        return $response->withHeader('Content-Type', 'application/json');
    });
};
