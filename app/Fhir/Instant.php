<?php

declare(strict_types=1);

namespace App\Fhir;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * Strict ISO-8601 parsing - an explicit offset (Z or +05:30) is required.
 * "2026-03-12T14:30" could be UTC or IST, and 5.5h is enough to flip the
 * 24h verdict, so we don't guess.
 */
final class Instant
{
    private const PATTERN = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2}(\.\d+)?)?(Z|[+-]\d{2}:\d{2})$/';

    /**
     * Null if missing, malformed or without an offset.
     */
    public static function tryParse(?string $value): ?CarbonImmutable
    {
        if ($value === null || preg_match(self::PATTERN, $value) !== 1) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return null; // matches the pattern but isn't a real date, e.g. 2026-02-30
        }
    }

    public static function toFhir(?string $value): ?string
    {
        return self::tryParse($value)?->toIso8601String();
    }

    private function __construct() {}
}
