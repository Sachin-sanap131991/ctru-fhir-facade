<?php

declare(strict_types=1);

namespace App\Fhir\Mappers;

use App\Fhir\Instant;
use App\Fhir\References;
use App\Fhir\Systems;
use App\Models\AdverseEvent;

/**
 * Adverse event report → FHIR R4 AdverseEvent.
 *
 * The internal `severity: SERIOUS` is a seriousness (regulatory) flag, not a
 * clinical intensity, so it maps to AdverseEvent.seriousness. FHIR severity
 * (mild / moderate / severe) is left empty because the source does not record it.
 *
 * @see https://hl7.org/fhir/R4/adverseevent.html
 */
final class AdverseEventMapper
{
    /**
     * @return array<string, mixed>
     */
    public function toFhir(AdverseEvent $event): array
    {
        return array_filter([
            'resourceType' => 'AdverseEvent',
            'id' => $event->id,
            'actuality' => 'actual',
            'event' => ['text' => $event->event_description],
            'subject' => References::participant($event->subject_screening_code),
            'date' => Instant::toFhir($event->occurred_at),
            'recordedDate' => Instant::toFhir($event->reported_at),
            'seriousness' => ['coding' => [$this->seriousness($event)]],
            'study' => [References::to('ResearchStudy', $event->trial_id)],
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @return array{system: string, code: string, display: string}
     */
    private function seriousness(AdverseEvent $event): array
    {
        [$code, $display] = match (true) {
            $event->isSerious() && $event->is_life_threatening => ['SeriousIsLifeThreatening', 'Is Life-threatening'],
            $event->isSerious() => ['Serious', 'Serious'],
            default => ['Non-serious', 'Non-serious'],
        };

        return ['system' => Systems::AE_SERIOUSNESS, 'code' => $code, 'display' => $display];
    }
}
