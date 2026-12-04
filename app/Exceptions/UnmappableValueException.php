<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Internal value with no FHIR mapping. Better to fail than send a regulator a
 * guessed status/phase.
 */
final class UnmappableValueException extends RuntimeException
{
    public static function for(string $field, string $value): self
    {
        return new self(sprintf('No FHIR mapping for %s value "%s".', $field, $value));
    }
}
