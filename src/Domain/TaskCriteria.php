<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Filtering, sorting and pagination options for listing tasks.
 */
final class TaskCriteria
{
    public const SORT_DUE_DATE = 'due_date';
    public const SORT_CREATED_AT = 'created_at';

    public const DIR_ASC = 'asc';
    public const DIR_DESC = 'desc';

    public function __construct(
        public readonly ?string $search = null,
        public readonly string $sort = self::SORT_CREATED_AT,
        public readonly string $direction = self::DIR_ASC,
        public readonly int $page = 1,
        public readonly int $perPage = 15,
    ) {
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }
}
