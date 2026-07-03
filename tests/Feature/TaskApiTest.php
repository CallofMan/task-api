<?php

declare(strict_types=1);

namespace Tests\Feature;

final class TaskApiTest extends ApiTestCase
{
    public function test_it_creates_a_task(): void
    {
        $response = $this->request('POST', '/api/tasks', [
            'title' => 'Написать отчёт',
            'description' => 'Квартальный отчёт',
            'due_date' => '2025-01-20T15:00:00',
            'priority' => 'high',
            'category' => 'Работа',
            'status' => 'pending',
        ]);

        self::assertSame(201, $response->getStatusCode());

        $body = $this->json($response);
        self::assertSame(1, $body['id']);
        self::assertSame('Написать отчёт', $body['title']);
        self::assertSame('high', $body['priority']);
        self::assertNotNull($body['created_at']);
    }

    public function test_it_rejects_a_task_without_title(): void
    {
        $response = $this->request('POST', '/api/tasks', ['description' => 'no title']);

        self::assertSame(422, $response->getStatusCode());
        $body = $this->json($response);
        self::assertArrayHasKey('title', $body['errors']);
    }

    public function test_it_rejects_invalid_enum_values(): void
    {
        $response = $this->request('POST', '/api/tasks', [
            'title' => 'x',
            'priority' => 'urgent',
        ]);

        self::assertSame(422, $response->getStatusCode());
        self::assertArrayHasKey('priority', $this->json($response)['errors']);
    }

    public function test_it_rejects_title_longer_than_255_chars(): void
    {
        $response = $this->request('POST', '/api/tasks', ['title' => str_repeat('a', 256)]);

        self::assertSame(422, $response->getStatusCode());
        self::assertArrayHasKey('title', $this->json($response)['errors']);
    }

    public function test_it_returns_a_single_task(): void
    {
        $id = $this->json($this->request('POST', '/api/tasks', ['title' => 'Find me']))['id'];

        $response = $this->request('GET', "/api/tasks/{$id}");

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('Find me', $this->json($response)['title']);
    }

    public function test_it_returns_404_for_missing_task(): void
    {
        $response = $this->request('GET', '/api/tasks/999');

        self::assertSame(404, $response->getStatusCode());
    }

    public function test_it_lists_tasks_with_pagination_metadata(): void
    {
        foreach (range(1, 3) as $i) {
            $this->request('POST', '/api/tasks', ['title' => "Task {$i}"]);
        }

        $response = $this->request('GET', '/api/tasks?per_page=2&page=1');
        $body = $this->json($response);

        self::assertSame(200, $response->getStatusCode());
        self::assertCount(2, $body['data']);
        self::assertSame(3, $body['meta']['total']);
        self::assertSame(2, $body['meta']['last_page']);
        self::assertSame(2, $body['meta']['per_page']);
    }

    public function test_it_searches_by_title(): void
    {
        $this->request('POST', '/api/tasks', ['title' => 'Buy milk']);
        $this->request('POST', '/api/tasks', ['title' => 'Call plumber']);

        $body = $this->json($this->request('GET', '/api/tasks?search=milk'));

        self::assertCount(1, $body['data']);
        self::assertSame('Buy milk', $body['data'][0]['title']);
    }

    public function test_it_sorts_by_due_date(): void
    {
        $this->request('POST', '/api/tasks', ['title' => 'Later', 'due_date' => '2025-12-01T10:00:00']);
        $this->request('POST', '/api/tasks', ['title' => 'Sooner', 'due_date' => '2025-01-01T10:00:00']);

        $body = $this->json($this->request('GET', '/api/tasks?sort=due_date&direction=asc'));

        self::assertSame('Sooner', $body['data'][0]['title']);
        self::assertSame('Later', $body['data'][1]['title']);
    }

    public function test_it_updates_a_task_partially(): void
    {
        $id = $this->json($this->request('POST', '/api/tasks', [
            'title' => 'Original',
            'priority' => 'low',
        ]))['id'];

        $response = $this->request('PUT', "/api/tasks/{$id}", ['status' => 'completed']);
        $body = $this->json($response);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('completed', $body['status']);
        self::assertSame('Original', $body['title']); // untouched
        self::assertSame('low', $body['priority']);   // untouched
    }

    public function test_it_deletes_a_task(): void
    {
        $id = $this->json($this->request('POST', '/api/tasks', ['title' => 'Delete me']))['id'];

        $delete = $this->request('DELETE', "/api/tasks/{$id}");
        self::assertSame(200, $delete->getStatusCode());

        self::assertSame(404, $this->request('GET', "/api/tasks/{$id}")->getStatusCode());
    }
}
