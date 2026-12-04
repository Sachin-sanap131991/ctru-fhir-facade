<?php

declare(strict_types=1);

namespace App\Events;

use App\Services\Cdsco\ClockAssessment;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired for LATE_DISPATCH / UNVERIFIABLE. Kept as an event so email/SMS alerts
 * can be hooked in later without touching the reporter.
 */
final readonly class SaeEscalationRequired
{
    use Dispatchable;

    public function __construct(
        public string $adverseEventId,
        public string $trialId,
        public ClockAssessment $assessment,
    ) {}
}
