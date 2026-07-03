<?php

declare(strict_types=1);

use App\Database\ConnectionFactory;
use App\Repository\PdoTaskRepository;
use App\Repository\TaskRepositoryInterface;
use DI\ContainerBuilder;
use Psr\Container\ContainerInterface;

use function DI\autowire;

/**
 * Build the PHP-DI container.
 *
 * @param array<string, mixed> $settings
 */
return static function (array $settings, string $projectRoot): ContainerInterface {
    $builder = new ContainerBuilder();

    if (($settings['env'] ?? 'production') === 'production') {
        $builder->enableCompilation($projectRoot . '/storage/cache');
    }

    $builder->addDefinitions([
        'settings' => $settings,
        'projectRoot' => $projectRoot,

        PDO::class => static fn (): PDO => ConnectionFactory::create(
            $settings['db'],
            $projectRoot
        ),

        TaskRepositoryInterface::class => autowire(PdoTaskRepository::class),
    ]);

    return $builder->build();
};
