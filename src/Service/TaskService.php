<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\PaginatedResult;
use App\Domain\Task;
use App\Domain\TaskCriteria;
use App\Exception\NotFoundException;
use App\Repository\TaskRepositoryInterface;
use App\Validation\TaskValidator;

/**
 * Application service that orchestrates task use-cases.
 */
final class TaskService
{
    public function __construct(
        private readonly TaskRepositoryInterface $repository,
        private readonly TaskValidator $validator,
    ) {
    }

    public function list(TaskCriteria $criteria): PaginatedResult
    {
        return $this->repository->paginate($criteria);
    }

    public function get(int $id): Task
    {
        return $this->repository->find($id) ?? throw new NotFoundException("Task {$id} not found.");
    }

    /**
     * @param array<string, mixed> $input
     */
    public function create(array $input): Task
    {
        $task = $this->validator->forCreate($input);

        return $this->repository->create($task);
    }

    /**
     * @param array<string, mixed> $input
     */
    public function update(int $id, array $input): Task
    {
        $existing = $this->get($id);
        $updated = $this->validator->forUpdate($existing, $input);
        $this->repository->update($updated);

        return $updated;
    }

    public function delete(int $id): void
    {
        if (!$this->repository->delete($id)) {
            throw new NotFoundException("Task {$id} not found.");
        }
    }
}
