<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\PaginatedResult;
use App\Domain\Task;
use App\Domain\TaskCriteria;

interface TaskRepositoryInterface
{
    public function paginate(TaskCriteria $criteria): PaginatedResult;

    public function find(int $id): ?Task;

    /**
     * Persist a new task and return it with the generated identifier.
     */
    public function create(Task $task): Task;

    public function update(Task $task): void;

    public function delete(int $id): bool;
}
