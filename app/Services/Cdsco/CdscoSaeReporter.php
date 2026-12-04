<?php

declare(strict_types=1);

namespace App\Services\Cdsco;

use App\Events\SaeEscalationRequired;
use App\Fhir\Mappers\AdverseEventMapper;
use App\Models\AdverseEvent;
use Illuminate\Support\Facades\Log;

/**
 * Prepares the CDSCO SAE dispatch for one adverse event.
 *
 * The latency is always computed here from the raw timestamps. The source's own
 * `statutory_clock_hours` is never trusted; if it disagrees with our figure we
 * log a data-quality warning, because one of the two systems is wrong.
 */
final readonly class CdscoSaeReporter
{
    public function __construct(
        private SaeReportingClock $clock,
        private AdverseEventMapper $mapper,
    ) {}

    /**
     * @return array<string, mixed> A FHIR Parameters resource (the $report-cdsco output).
     */
    public function report(AdverseEvent $event): array
    {
        $assessment = $this->clock->assess($event->isSerious(), $event->occurred_at, $event->reported_at);

        $this->warnOnSourceDrift($event, $assessment);

        if ($assessment->status->requiresEscalation()) {
            SaeEscalationRequired::dispatch($event->id, $event->trial_id, $assessment);
        }

        return [
            'resourceType' => 'Parameters',
            'parameter' => array_values(array_filter([
                ['name' => 'compliance_status', 'valueCode' => $assessment->status->value],
                $assessment->latencyHours() === null ? null : ['name' => 'latency_hours', 'valueDecimal' => $assessment->latencyHours()],
                ['name' => 'statutory_window_hours', 'valueInteger' => (int) config('fhir.sae_reporting_window_hours')],
                ['name' => 'escalated', 'valueBoolean' => $assessment->status->requiresEscalation()],
                ['name' => 'assessment', 'valueString' => $assessment->reason],
                ['name' => 'adverseEvent', 'resource' => $this->mapper->toFhir($event)],
            ])),
        ];
    }

    private function warnOnSourceDrift(AdverseEvent $event, ClockAssessment $assessment): void
    {
        $computed = $assessment->latencyHours();
        $declared = $event->statutory_clock_hours;

        if ($computed !== null && $declared !== null && abs($computed - $declared) > 0.01) {
            Log::warning('Source statutory_clock_hours disagrees with computed latency', [
                'adverse_event_id' => $event->id,
                'declared_hours' => $declared,
                'computed_hours' => $computed,
            ]);
        }
    }
}
