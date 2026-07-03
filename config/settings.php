<?php

declare(strict_types=1);

/**
 * Application settings, resolved from environment variables.
 *
 * @return array<string, mixed>
 */
return static function (): array {
    $env = static fn (string $key, ?string $default = null): ?string => $_ENV[$key] ?? $default;

    $appEnv = $env('APP_ENV', 'production');

    return [
        'env' => $appEnv,
        'debug' => filter_var($env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOL),
        'db' => [
            'driver' => $env('DB_DRIVER', 'sqlite'),
            'sqlite_path' => $env('DB_SQLITE_PATH', 'storage/database.sqlite'),
            'host' => $env('DB_HOST', '127.0.0.1'),
            'port' => (int) $env('DB_PORT', '3306'),
            'database' => $env('DB_DATABASE', 'task_api'),
            'username' => $env('DB_USERNAME', 'root'),
            'password' => $env('DB_PASSWORD', ''),
        ],
    ];
};
