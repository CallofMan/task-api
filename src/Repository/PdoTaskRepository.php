<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\PaginatedResult;
use App\Domain\Task;
use App\Domain\TaskCriteria;
use PDO;

final class PdoTaskRepository implements TaskRepositoryInterface
{
    /** Columns that clients are allowed to sort by. */
    private const SORTABLE = [
        TaskCriteria::SORT_DUE_DATE => 'due_date',
        TaskCriteria::SORT_CREATED_AT => 'created_at',
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function paginate(TaskCriteria $criteria): PaginatedResult
    {
        [$where, $params] = $this->buildWhere($criteria);

        $total = (int) $this->run(
            "SELECT COUNT(*) FROM tasks {$where}",
            $params
        )->fetchColumn();

        $column = self::SORTABLE[$criteria->sort] ?? 'created_at';
        $direction = $criteria->direction === TaskCriteria::DIR_DESC ? 'DESC' : 'ASC';

        // Column and direction are validated against whitelists, never taken raw from input.
        $sql = "SELECT * FROM tasks {$where} ORDER BY {$column} {$direction}, id {$direction} "
            . 'LIMIT :limit OFFSET :offset';

        $statement = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->bindValue(':limit', $criteria->perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $criteria->offset(), PDO::PARAM_INT);
        $statement->execute();

        $items = array_map(
            static fn (array $row): Task => Task::fromRow($row),
            $statement->fetchAll(PDO::FETCH_ASSOC)
        );

        return new PaginatedResult($items, $total, $criteria->page, $criteria->perPage);
    }

    public function find(int $id): ?Task
    {
        $row = $this->run('SELECT * FROM tasks WHERE id = :id', [':id' => $id])
            ->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : Task::fromRow($row);
    }

    public function create(Task $task): Task
    {
        $this->run(
            'INSERT INTO tasks (title, description, due_date, created_at, status, priority, category)
             VALUES (:title, :description, :due_date, :created_at, :status, :priority, :category)',
            $this->toParams($task)
        );

        $id = (int) $this->pdo->lastInsertId();

        return new Task(
            id: $id,
            title: $task->title,
            description: $task->description,
            dueDate: $task->dueDate,
            createdAt: $task->createdAt,
            status: $task->status,
            priority: $task->priority,
            category: $task->category,
        );
    }

    public function update(Task $task): void
    {
        // created_at is immutable, so it is intentionally excluded from the UPDATE.
        $params = $this->toParams($task);
        unset($params[':created_at']);
        $params[':id'] = $task->id;

        $this->run(
            'UPDATE tasks SET
                title = :title,
                description = :description,
                due_date = :due_date,
                status = :status,
                priority = :priority,
                category = :category
             WHERE id = :id',
            $params
        );
    }

    public function delete(int $id): bool
    {
        return $this->run('DELETE FROM tasks WHERE id = :id', [':id' => $id])->rowCount() > 0;
    }

    /**
     * @param TaskCriteria $criteria
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildWhere(TaskCriteria $criteria): array
    {
        if ($criteria->search === null || $criteria->search === '') {
            return ['', []];
        }

        return [
            'WHERE title LIKE :search',
            [':search' => '%' . $criteria->search . '%'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function toParams(Task $task): array
    {
        return [
            ':title' => $task->title,
            ':description' => $task->description,
            ':due_date' => $task->dueDate?->format('Y-m-d H:i:s'),
            ':created_at' => $task->createdAt->format('Y-m-d H:i:s'),
            ':status' => $task->status->value,
            ':priority' => $task->priority->value,
            ':category' => $task->category,
        ];
    }

    /**
     * @param array<string, mixed> $params
     */
    private function run(string $sql, array $params): \PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement;
    }
}
