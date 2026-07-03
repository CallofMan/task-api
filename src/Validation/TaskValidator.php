<?php

declare(strict_types=1);

namespace App\Validation;

use App\Domain\Enum\Priority;
use App\Domain\Enum\Status;
use App\Domain\Task;
use App\Exception\ValidationException;
use DateTimeImmutable;
use Throwable;

/**
 * Validates raw request payloads and turns them into {@see Task} entities.
 */
final class TaskValidator
{
    private const TITLE_MAX = 255;

    /**
     * Validate a payload for creating a task.
     *
     * @param array<string, mixed> $input
     */
    public function forCreate(array $input): Task
    {
        $errors = [];

        $title = $this->validateTitle($input['title'] ?? null, $errors, required: true);
        $description = $this->validateNullableString($input, 'description', $errors);
        $category = $this->validateNullableString($input, 'category', $errors);
        $dueDate = $this->validateDate($input, 'due_date', $errors);
        $createdAt = $this->validateDate($input, 'created_at', $errors) ?? new DateTimeImmutable();
        $status = $this->validateEnum($input, 'status', Status::class, $errors) ?? Status::Pending;
        $priority = $this->validateEnum($input, 'priority', Priority::class, $errors) ?? Priority::Medium;

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        /** @var string $title */
        return new Task(
            id: null,
            title: $title,
            description: $description,
            dueDate: $dueDate,
            createdAt: $createdAt,
            status: $status,
            priority: $priority,
            category: $category,
        );
    }

    /**
     * Apply a partial-update payload on top of an existing task.
     *
     * @param array<string, mixed> $input
     */
    public function forUpdate(Task $existing, array $input): Task
    {
        $errors = [];

        $title = $existing->title;
        if (array_key_exists('title', $input)) {
            $title = $this->validateTitle($input['title'], $errors, required: true) ?? $title;
        }

        $description = array_key_exists('description', $input)
            ? $this->validateNullableString($input, 'description', $errors)
            : $existing->description;

        $category = array_key_exists('category', $input)
            ? $this->validateNullableString($input, 'category', $errors)
            : $existing->category;

        $dueDate = array_key_exists('due_date', $input)
            ? $this->validateDate($input, 'due_date', $errors)
            : $existing->dueDate;

        $status = array_key_exists('status', $input)
            ? ($this->validateEnum($input, 'status', Status::class, $errors) ?? $existing->status)
            : $existing->status;

        $priority = array_key_exists('priority', $input)
            ? ($this->validateEnum($input, 'priority', Priority::class, $errors) ?? $existing->priority)
            : $existing->priority;

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return new Task(
            id: $existing->id,
            title: $title,
            description: $description,
            dueDate: $dueDate,
            createdAt: $existing->createdAt,
            status: $status,
            priority: $priority,
            category: $category,
        );
    }

    /**
     * @param array<string, string> $errors
     */
    private function validateTitle(mixed $value, array &$errors, bool $required): ?string
    {
        if ($value === null || $value === '') {
            if ($required) {
                $errors['title'] = 'The title field is required.';
            }
            return null;
        }

        if (!is_string($value)) {
            $errors['title'] = 'The title must be a string.';
            return null;
        }

        $value = trim($value);
        if ($value === '') {
            $errors['title'] = 'The title field is required.';
            return null;
        }

        if (mb_strlen($value) > self::TITLE_MAX) {
            $errors['title'] = 'The title may not be greater than ' . self::TITLE_MAX . ' characters.';
            return null;
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, string> $errors
     */
    private function validateNullableString(array $input, string $field, array &$errors): ?string
    {
        $value = $input[$field] ?? null;
        if ($value === null) {
            return null;
        }

        if (!is_string($value)) {
            $errors[$field] = "The {$field} must be a string.";
            return null;
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, string> $errors
     */
    private function validateDate(array $input, string $field, array &$errors): ?DateTimeImmutable
    {
        $value = $input[$field] ?? null;
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_string($value)) {
            $errors[$field] = "The {$field} must be a valid date string.";
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (Throwable) {
            $errors[$field] = "The {$field} is not a valid date (expected ISO 8601, e.g. 2025-01-20T15:00:00).";
            return null;
        }
    }

    /**
     * @param array<string, mixed> $input
     * @param class-string $enum
     * @param array<string, string> $errors
     */
    private function validateEnum(array $input, string $field, string $enum, array &$errors): ?object
    {
        $value = $input[$field] ?? null;
        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value)) {
            $case = $enum::tryFrom($value);
            if ($case !== null) {
                return $case;
            }
        }

        $allowed = implode(', ', array_map(static fn ($c) => $c->value, $enum::cases()));
        $errors[$field] = "The {$field} must be one of: {$allowed}.";

        return null;
    }
}
