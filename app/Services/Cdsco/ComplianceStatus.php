<?php

declare(strict_types=1);

namespace App\Services\Cdsco;

enum ComplianceStatus: string
{
    case CompliantWithin24h = 'COMPLIANT_WITHIN_24H';
    case LateDispatch = 'LATE_DISPATCH';
    case NotApplicable = 'NOT_APPLICABLE';
    case Unverifiable = 'UNVERIFIABLE';

    // If we can't prove it was on time, treat it like it wasn't.
    public function requiresEscalation(): bool
    {
        return $this === self::LateDispatch || $this === self::Unverifiable;
    }
}
