<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use RuntimeException;

/**
 * Builds a configured PDO connection for the selected driver.
 */
final class ConnectionFactory
{
    /**
     * @param array<string, mixed> $config the "db" settings section
     */
    public static function create(array $config, string $projectRoot): PDO
    {
        $driver = (string) ($config['driver'] ?? 'sqlite');

        $pdo = match ($driver) {
            'sqlite' => self::sqlite((string) $config['sqlite_path'], $projectRoot),
            'mysql' => self::mysql($config),
            default => throw new RuntimeException("Unsupported DB driver: {$driver}"),
        };

        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        if ($driver === 'sqlite') {
            $pdo->exec('PRAGMA foreign_keys = ON');
        }

        return $pdo;
    }

    private static function sqlite(string $path, string $projectRoot): PDO
    {
        if ($path !== ':memory:' && !self::isAbsolute($path)) {
            $path = $projectRoot . DIRECTORY_SEPARATOR . $path;
        }

        if ($path !== ':memory:') {
            $dir = dirname($path);
            if (!is_dir($dir)) {
                mkdir($dir, 0o775, true);
            }
        }

        return new PDO('sqlite:' . $path);
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function mysql(array $config): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $config['host'],
            $config['port'],
            $config['database'],
        );

        return new PDO($dsn, (string) $config['username'], (string) $config['password']);
    }

    private static function isAbsolute(string $path): bool
    {
        return str_starts_with($path, '/') || (bool) preg_match('#^[A-Za-z]:[\\\\/]#', $path);
    }
}
