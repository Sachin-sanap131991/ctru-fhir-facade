<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Raised when an internal value has no agreed FHIR equivalent.
 *
 * We fail loudly instead of guessing: sending a wrong status or phase to a
 * regulator is worse than sending nothing.
 */
final class UnmappableValueException extends RuntimeException
{
    public static function for(string $field, string $value): self
    {
        return new self(sprintf('No FHIR mapping for %s value "%s".', $field, $value));
    }
}
