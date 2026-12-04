<?php

declare(strict_types=1);

namespace App\Fhir\Terminology;

use App\Exceptions\UnmappableValueException;

/**
 * Internal subject status → FHIR R4 ResearchSubject.status (required binding).
 *
 * @see https://hl7.org/fhir/R4/valueset-research-subject-status.html
 */
enum SubjectStatus: string
{
    case Screening = 'screening';
    case Enrolled = 'enrolled';
    case Completed = 'completed';
    case Withdrawn = 'withdrawn';

    public static function fromInternal(string $value): self
    {
        return self::tryFrom($value) ?? throw UnmappableValueException::for('trial_subject.status', $value);
    }

    public function fhirCode(): string
    {
        return match ($this) {
            self::Screening => 'screening',
            self::Enrolled => 'on-study',
            self::Completed => 'off-study',
            self::Withdrawn => 'withdrawn',
        };
    }
}
