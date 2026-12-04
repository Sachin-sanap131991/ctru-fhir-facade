<?php

declare(strict_types=1);

namespace App\Fhir;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * Strict parser for timestamps that feed regulatory output.
 *
 * Only full ISO-8601 date-times with an explicit offset ("Z" or "±hh:mm") are
 * accepted. A naive "2026-03-12 14:30" could be UTC or IST: a 5.5 hour ambiguity
 * that can flip a 24-hour statutory verdict, so we refuse to guess.
 */
final class Instant
{
    private const PATTERN = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2}(\.\d+)?)?(Z|[+-]\d{2}:\d{2})$/';

    /**
     * Parse a timestamp, keeping its original offset. Returns null when the value
     * is missing, malformed or has no offset.
     */
    public static function tryParse(?string $value): ?CarbonImmutable
    {
        if ($value === null || preg_match(self::PATTERN, $value) !== 1) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return null; // e.g. "2026-02-30T10:00Z": well-formed but not a real date.
        }
    }

    /**
     * FHIR dateTime form of a stored timestamp, or null if it is not trustworthy.
     */
    public static function toFhir(?string $value): ?string
    {
        return self::tryParse($value)?->toIso8601String();
    }

    private function __construct() {}
}
