<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;

/**
 * Thrown when request input fails validation. Carries per-field error messages.
 */
final class ValidationException extends RuntimeException
{
    /**
     * @param array<string, string> $errors field name => message
     */
    public function __construct(private readonly array $errors)
    {
        parent::__construct('Validation failed.');
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
