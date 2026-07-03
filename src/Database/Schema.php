<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

/**
 * Creates the database schema. Kept idempotent so it doubles as a lightweight migration.
 */
final class Schema
{
    public static function migrate(PDO $pdo): void
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        $autoIncrement = $driver === 'mysql'
            ? 'BIGINT AUTO_INCREMENT PRIMARY KEY'
            : 'INTEGER PRIMARY KEY AUTOINCREMENT';

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS tasks (
                id {$autoIncrement},
                title VARCHAR(255) NOT NULL,
                description TEXT NULL,
                due_date DATETIME NULL,
                created_at DATETIME NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                priority VARCHAR(20) NOT NULL DEFAULT 'medium',
                category VARCHAR(255) NULL
            )"
        );

        // Helpful indexes for search and sorting.
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_tasks_due_date ON tasks (due_date)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_tasks_created_at ON tasks (created_at)');
    }
}
