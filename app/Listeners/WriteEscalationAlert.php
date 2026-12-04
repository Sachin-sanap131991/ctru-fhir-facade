<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\SaeEscalationRequired;
use Illuminate\Support\Facades\Log;

/**
 * Writes the escalation alert to the dedicated `escalation` log channel
 * (storage/logs/escalation.log), separate from application noise.
 */
final class WriteEscalationAlert
{
    public function handle(SaeEscalationRequired $event): void
    {
        Log::channel('escalation')->critical('SAE statutory reporting escalation', [
            'adverse_event_id' => $event->adverseEventId,
            'trial_id' => $event->trialId,
            'compliance_status' => $event->assessment->status->value,
            'latency_hours' => $event->assessment->latencyHours(),
            'reason' => $event->assessment->reason,
        ]);
    }
}
