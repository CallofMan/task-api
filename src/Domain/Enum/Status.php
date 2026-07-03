<?php

declare(strict_types=1);

namespace App\Domain\Enum;

/**
 * Task completion status.
 */
enum Status: string
{
    case Pending = 'pending';
    case Completed = 'completed';
}
