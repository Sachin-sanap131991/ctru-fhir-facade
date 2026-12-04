<?php

declare(strict_types=1);

namespace App\Events;

use App\Services\Cdsco\ClockAssessment;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A Serious Adverse Event breached (or cannot be shown to meet) the 24-hour clock.
 *
 * Raised as an event so alerting channels (log, email, pager) can be added as
 * listeners without touching the reporting logic.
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
