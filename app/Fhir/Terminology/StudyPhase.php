<?php

declare(strict_types=1);

namespace App\Fhir\Terminology;

use App\Exceptions\UnmappableValueException;

/**
 * Internal phase label → HL7 research-study-phase code.
 *
 * @see https://hl7.org/fhir/R4/codesystem-research-study-phase.html
 */
enum StudyPhase: string
{
    case PhaseI = 'Phase I';
    case PhaseIToII = 'Phase I/II';
    case PhaseII = 'Phase II';
    case PhaseIIToIII = 'Phase II/III';
    case PhaseIII = 'Phase III';
    case PhaseIV = 'Phase IV';

    public static function fromInternal(string $value): self
    {
        return self::tryFrom($value) ?? throw UnmappableValueException::for('trial.phase', $value);
    }

    public function fhirCode(): string
    {
        return match ($this) {
            self::PhaseI => 'phase-1',
            self::PhaseIToII => 'phase-1-phase-2',
            self::PhaseII => 'phase-2',
            self::PhaseIIToIII => 'phase-2-phase-3',
            self::PhaseIII => 'phase-3',
            self::PhaseIV => 'phase-4',
        };
    }

    public function display(): string
    {
        return match ($this) {
            self::PhaseI => 'Phase 1',
            self::PhaseIToII => 'Phase 1/Phase 2',
            self::PhaseII => 'Phase 2',
            self::PhaseIIToIII => 'Phase 2/Phase 3',
            self::PhaseIII => 'Phase 3',
            self::PhaseIV => 'Phase 4',
        };
    }
}
