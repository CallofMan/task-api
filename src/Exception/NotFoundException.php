<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;

/**
 * Thrown when a requested resource does not exist.
 */
final class NotFoundException extends RuntimeException
{
}
