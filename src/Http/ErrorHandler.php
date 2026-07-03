<?php

declare(strict_types=1);

namespace App\Http;

use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Exception\HttpNotFoundException;
use Throwable;

/**
 * Converts thrown exceptions into consistent JSON error responses.
 */
final class ErrorHandler
{
    public function __construct(
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly bool $debug = false,
    ) {
    }

    public function __invoke(
        ServerRequestInterface $request,
        Throwable $exception,
        bool $displayErrorDetails,
        bool $logErrors,
        bool $logErrorDetails,
    ): ResponseInterface {
        [$status, $payload] = $this->map($exception);

        if ($this->debug && $status >= 500) {
            $payload['exception'] = [
                'type' => $exception::class,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile() . ':' . $exception->getLine(),
            ];
        }

        $response = $this->responseFactory->createResponse($status);
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }

    /**
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function map(Throwable $exception): array
    {
        return match (true) {
            $exception instanceof ValidationException => [
                422,
                ['message' => 'Validation failed.', 'errors' => $exception->errors()],
            ],
            $exception instanceof NotFoundException,
            $exception instanceof HttpNotFoundException => [
                404,
                ['message' => $exception->getMessage() ?: 'Resource not found.'],
            ],
            $exception instanceof HttpMethodNotAllowedException => [
                405,
                ['message' => 'Method not allowed.'],
            ],
            default => [
                500,
                ['message' => 'Internal server error.'],
            ],
        };
    }
}
