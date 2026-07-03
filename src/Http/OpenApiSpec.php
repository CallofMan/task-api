<?php

declare(strict_types=1);

namespace App\Http;

use OpenApi\Attributes as OA;

/**
 * Top-level OpenAPI document metadata and reusable schemas.
 */
#[OA\Info(
    version: '1.0.0',
    title: 'Task API',
    description: 'REST API for managing a to-do list of tasks.',
)]
#[OA\Server(url: '/', description: 'Current host')]
#[OA\Schema(
    schema: 'Task',
    title: 'Task',
    required: ['id', 'title', 'created_at', 'status', 'priority'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'title', type: 'string', maxLength: 255, example: 'Buy groceries'),
        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Milk, bread, eggs'),
        new OA\Property(property: 'due_date', type: 'string', format: 'date-time', nullable: true, example: '2025-01-20T15:00:00+00:00'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2025-01-10T09:00:00+00:00'),
        new OA\Property(property: 'status', type: 'string', enum: ['pending', 'completed'], example: 'pending'),
        new OA\Property(property: 'priority', type: 'string', enum: ['low', 'medium', 'high'], example: 'high'),
        new OA\Property(property: 'category', type: 'string', nullable: true, example: 'Home'),
    ]
)]
#[OA\Schema(
    schema: 'TaskInput',
    title: 'TaskInput',
    required: ['title'],
    properties: [
        new OA\Property(property: 'title', type: 'string', maxLength: 255, example: 'Buy groceries'),
        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Milk, bread, eggs'),
        new OA\Property(property: 'due_date', type: 'string', format: 'date-time', nullable: true, example: '2025-01-20T15:00:00'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', nullable: true, description: 'Optional; defaults to now.', example: '2025-01-10T09:00:00'),
        new OA\Property(property: 'status', type: 'string', enum: ['pending', 'completed'], default: 'pending'),
        new OA\Property(property: 'priority', type: 'string', enum: ['low', 'medium', 'high'], default: 'medium'),
        new OA\Property(property: 'category', type: 'string', nullable: true, example: 'Home'),
    ]
)]
#[OA\Schema(
    schema: 'TaskCollection',
    title: 'TaskCollection',
    properties: [
        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Task')),
        new OA\Property(
            property: 'meta',
            properties: [
                new OA\Property(property: 'total', type: 'integer', example: 42),
                new OA\Property(property: 'page', type: 'integer', example: 1),
                new OA\Property(property: 'per_page', type: 'integer', example: 15),
                new OA\Property(property: 'last_page', type: 'integer', example: 3),
            ],
            type: 'object'
        ),
    ]
)]
#[OA\Schema(
    schema: 'Message',
    properties: [new OA\Property(property: 'message', type: 'string', example: 'Task deleted successfully')]
)]
#[OA\Schema(
    schema: 'Error',
    properties: [new OA\Property(property: 'message', type: 'string', example: 'Task 1 not found.')]
)]
#[OA\Schema(
    schema: 'ValidationError',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'Validation failed.'),
        new OA\Property(
            property: 'errors',
            type: 'object',
            example: ['title' => 'The title field is required.']
        ),
    ]
)]
final class OpenApiSpec
{
}
