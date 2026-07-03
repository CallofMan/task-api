<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Domain\TaskCriteria;
use App\Service\TaskService;
use OpenApi\Attributes as OA;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

#[OA\Tag(name: 'Tasks', description: 'Managing to-do list tasks')]
final class TaskController
{
    private const PER_PAGE_DEFAULT = 15;
    private const PER_PAGE_MAX = 100;

    public function __construct(private readonly TaskService $service)
    {
    }

    #[OA\Get(
        path: '/api/tasks',
        summary: 'List tasks with search, sorting and pagination',
        tags: ['Tasks'],
        parameters: [
            new OA\Parameter(name: 'search', in: 'query', description: 'Case-insensitive search by title', required: false, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'sort', in: 'query', description: 'Field to sort by', required: false, schema: new OA\Schema(type: 'string', enum: ['due_date', 'created_at'], default: 'created_at')),
            new OA\Parameter(name: 'direction', in: 'query', description: 'Sort direction', required: false, schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'], default: 'asc')),
            new OA\Parameter(name: 'page', in: 'query', description: 'Page number (1-based)', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, default: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', description: 'Items per page (max 100)', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, default: 15)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'A paginated list of tasks', content: new OA\JsonContent(ref: '#/components/schemas/TaskCollection')),
        ]
    )]
    public function index(Request $request, Response $response): Response
    {
        $criteria = $this->criteriaFromQuery((array) $request->getQueryParams());

        return $this->json($response, $this->service->list($criteria)->toArray());
    }

    #[OA\Get(
        path: '/api/tasks/{id}',
        summary: 'Get a single task by id',
        tags: ['Tasks'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'The task', content: new OA\JsonContent(ref: '#/components/schemas/Task')),
            new OA\Response(response: 404, description: 'Task not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function show(Request $request, Response $response, string $id): Response
    {
        return $this->json($response, $this->service->get((int) $id)->toArray());
    }

    #[OA\Post(
        path: '/api/tasks',
        summary: 'Create a new task',
        tags: ['Tasks'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/TaskInput')),
        responses: [
            new OA\Response(response: 201, description: 'Task created', content: new OA\JsonContent(ref: '#/components/schemas/Task')),
            new OA\Response(response: 422, description: 'Validation failed', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ]
    )]
    public function store(Request $request, Response $response): Response
    {
        $task = $this->service->create($this->body($request));

        return $this->json($response, $task->toArray(), 201);
    }

    #[OA\Put(
        path: '/api/tasks/{id}',
        summary: 'Update an existing task (partial updates supported)',
        tags: ['Tasks'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/TaskInput')),
        responses: [
            new OA\Response(response: 200, description: 'Task updated', content: new OA\JsonContent(ref: '#/components/schemas/Task')),
            new OA\Response(response: 404, description: 'Task not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Validation failed', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ]
    )]
    public function update(Request $request, Response $response, string $id): Response
    {
        $task = $this->service->update((int) $id, $this->body($request));

        return $this->json($response, $task->toArray());
    }

    #[OA\Delete(
        path: '/api/tasks/{id}',
        summary: 'Delete a task by id',
        tags: ['Tasks'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Task deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
            new OA\Response(response: 404, description: 'Task not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function destroy(Request $request, Response $response, string $id): Response
    {
        $this->service->delete((int) $id);

        return $this->json($response, ['message' => 'Task deleted successfully']);
    }

    /**
     * @param array<string, mixed> $query
     */
    private function criteriaFromQuery(array $query): TaskCriteria
    {
        $sort = in_array($query['sort'] ?? null, [TaskCriteria::SORT_DUE_DATE, TaskCriteria::SORT_CREATED_AT], true)
            ? (string) $query['sort']
            : TaskCriteria::SORT_CREATED_AT;

        $direction = strtolower((string) ($query['direction'] ?? '')) === TaskCriteria::DIR_DESC
            ? TaskCriteria::DIR_DESC
            : TaskCriteria::DIR_ASC;

        $page = max(1, (int) ($query['page'] ?? 1));

        $perPage = (int) ($query['per_page'] ?? self::PER_PAGE_DEFAULT);
        $perPage = max(1, min(self::PER_PAGE_MAX, $perPage ?: self::PER_PAGE_DEFAULT));

        $search = isset($query['search']) ? trim((string) $query['search']) : null;

        return new TaskCriteria(
            search: $search !== '' ? $search : null,
            sort: $sort,
            direction: $direction,
            page: $page,
            perPage: $perPage,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function body(Request $request): array
    {
        $parsed = $request->getParsedBody();

        return is_array($parsed) ? $parsed : [];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function json(Response $response, array $data, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
