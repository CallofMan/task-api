<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Enum\Priority;
use App\Domain\Enum\Status;
use App\Domain\Task;
use App\Exception\ValidationException;
use App\Validation\TaskValidator;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class TaskValidatorTest extends TestCase
{
    private TaskValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new TaskValidator();
    }

    public function test_for_create_applies_defaults(): void
    {
        $task = $this->validator->forCreate(['title' => 'Test']);

        self::assertSame('Test', $task->title);
        self::assertSame(Status::Pending, $task->status);
        self::assertSame(Priority::Medium, $task->priority);
        self::assertNull($task->dueDate);
        self::assertNotNull($task->createdAt);
    }

    public function test_for_create_trims_title(): void
    {
        $task = $this->validator->forCreate(['title' => '  Spaced  ']);

        self::assertSame('Spaced', $task->title);
    }

    public function test_for_create_throws_on_missing_title(): void
    {
        $this->expectException(ValidationException::class);

        $this->validator->forCreate([]);
    }

    public function test_for_create_collects_multiple_errors(): void
    {
        try {
            $this->validator->forCreate([
                'title' => '',
                'priority' => 'nope',
                'due_date' => 'not-a-date',
            ]);
            self::fail('Expected ValidationException.');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('title', $e->errors());
            self::assertArrayHasKey('priority', $e->errors());
            self::assertArrayHasKey('due_date', $e->errors());
        }
    }

    public function test_for_update_only_changes_provided_fields(): void
    {
        $existing = new Task(
            id: 1,
            title: 'Keep',
            description: 'Desc',
            dueDate: null,
            createdAt: new DateTimeImmutable('2025-01-01T00:00:00'),
            status: Status::Pending,
            priority: Priority::Low,
            category: 'Work',
        );

        $updated = $this->validator->forUpdate($existing, ['status' => 'completed']);

        self::assertSame('Keep', $updated->title);
        self::assertSame('Desc', $updated->description);
        self::assertSame(Priority::Low, $updated->priority);
        self::assertSame(Status::Completed, $updated->status);
        self::assertEquals($existing->createdAt, $updated->createdAt);
    }
}
