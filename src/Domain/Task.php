<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Enum\Priority;
use App\Domain\Enum\Status;
use DateTimeImmutable;

/**
 * Task entity — an item of a to-do list.
 */
final class Task
{
    public function __construct(
        public readonly ?int $id,
        public string $title,
        public ?string $description,
        public ?DateTimeImmutable $dueDate,
        public DateTimeImmutable $createdAt,
        public Status $status,
        public Priority $priority,
        public ?string $category,
    ) {
    }

    /**
     * Build an entity from a raw database row.
     *
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            title: (string) $row['title'],
            description: $row['description'] !== null ? (string) $row['description'] : null,
            dueDate: $row['due_date'] !== null ? new DateTimeImmutable((string) $row['due_date']) : null,
            createdAt: new DateTimeImmutable((string) $row['created_at']),
            status: Status::from((string) $row['status']),
            priority: Priority::from((string) $row['priority']),
            category: $row['category'] !== null ? (string) $row['category'] : null,
        );
    }

    /**
     * Representation returned by the API.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'due_date' => $this->dueDate?->format(DATE_ATOM),
            'created_at' => $this->createdAt->format(DATE_ATOM),
            'status' => $this->status->value,
            'priority' => $this->priority->value,
            'category' => $this->category,
        ];
    }
}
