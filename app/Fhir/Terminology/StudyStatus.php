<?php

declare(strict_types=1);

namespace App\Fhir\Terminology;

use App\Exceptions\UnmappableValueException;

/**
 * R4 has no "recruiting" status, closest is "active".
 *
 * @see https://hl7.org/fhir/R4/valueset-research-study-status.html
 */
enum StudyStatus: string
{
    case Approved = 'approved';
    case Recruiting = 'recruiting';
    case Suspended = 'suspended';
    case Completed = 'completed';
    case Withdrawn = 'withdrawn';

    public static function fromInternal(string $value): self
    {
        return self::tryFrom($value) ?? throw UnmappableValueException::for('trial.status', $value);
    }

    public function fhirCode(): string
    {
        return match ($this) {
            self::Approved => 'approved',
            self::Recruiting => 'active',
            self::Suspended => 'temporarily-closed-to-accrual',
            self::Completed => 'completed',
            self::Withdrawn => 'withdrawn',
        };
    }
}
