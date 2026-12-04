<?php

declare(strict_types=1);

namespace App\Services\Cdsco;

/**
 * Outcome of the SAE statutory reporting clock.
 */
enum ComplianceStatus: string
{
    /** Serious event, reported at or before the statutory limit. */
    case CompliantWithin24h = 'COMPLIANT_WITHIN_24H';

    /** Serious event, reported after the statutory limit. */
    case LateDispatch = 'LATE_DISPATCH';

    /** Non-serious event: the SAE clock does not apply. */
    case NotApplicable = 'NOT_APPLICABLE';

    /** Serious event whose timestamps cannot prove compliance either way. */
    case Unverifiable = 'UNVERIFIABLE';

    /**
     * A late report is a breach; an unprovable one is treated as a potential breach.
     */
    public function requiresEscalation(): bool
    {
        return $this === self::LateDispatch || $this === self::Unverifiable;
    }
}
