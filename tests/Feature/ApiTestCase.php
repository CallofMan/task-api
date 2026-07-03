<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Factory\StreamFactory;

/**
 * Boots a fresh Slim application backed by an in-memory SQLite database for each test.
 */
abstract class ApiTestCase extends TestCase
{
    protected App $app;

    protected function setUp(): void
    {
        $_ENV['DB_DRIVER'] = 'sqlite';
        $_ENV['DB_SQLITE_PATH'] = ':memory:';
        $_ENV['APP_ENV'] = 'testing';
        $_ENV['APP_DEBUG'] = 'true';

        $projectRoot = dirname(__DIR__, 2);
        $this->app = (require $projectRoot . '/config/bootstrap.php')($projectRoot);
    }

    /**
     * @param array<string, mixed>|null $body
     */
    protected function request(string $method, string $path, ?array $body = null): ResponseInterface
    {
        $request = (new ServerRequestFactory())->createServerRequest($method, $path);

        if ($body !== null) {
            $stream = (new StreamFactory())->createStream(json_encode($body, JSON_UNESCAPED_UNICODE));
            $request = $request
                ->withHeader('Content-Type', 'application/json')
                ->withBody($stream);
        }

        return $this->app->handle($request);
    }

    /**
     * @return array<string, mixed>
     */
    protected function json(ResponseInterface $response): array
    {
        return (array) json_decode((string) $response->getBody(), true);
    }
}
