<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AdverseEvent;
use App\Models\Trial;
use App\Services\Cdsco\SaeReportingClock;
use Illuminate\Contracts\View\View;

final class DocsController
{
    /**
     * API console with a small overview on top. SAE figures come straight from
     * the clock (not $report-cdsco), so opening the page doesn't write audit
     * entries or escalation alerts.
     */
    public function __invoke(SaeReportingClock $clock): View
    {
        $window = (int) config('fhir.sae_reporting_window_hours');

        $saes = AdverseEvent::query()->orderBy('id')->get()
            ->map(fn (AdverseEvent $event): array => [
                'id' => $event->id,
                'subject' => $event->subject_screening_code,
                'description' => $event->event_description,
                'assessment' => $clock->assess($event->isSerious(), $event->occurred_at, $event->reported_at),
            ])
            ->filter(fn (array $sae): bool => $sae['assessment']->latencySeconds !== null)
            ->values();

        // chart axis: at least 3x the window, rounded up to whole 12h steps
        $longest = $saes->max(fn (array $sae): float => $sae['assessment']->latencyHours()) ?? 0;
        $axisHours = (int) (ceil(max($window * 3, $longest * 1.1) / 12) * 12);

        return view('docs', [
            'trials' => Trial::query()->withCount('subjects')->orderBy('id')->get(),
            'saes' => $saes,
            'lateCount' => $saes->filter(fn (array $sae): bool => $sae['assessment']->status->requiresEscalation())->count(),
            'window' => $window,
            'axisHours' => $axisHours,
        ]);
    }
}
