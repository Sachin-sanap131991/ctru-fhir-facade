<?php

declare(strict_types=1);

namespace App\Fhir\Mappers;

use App\Fhir\Instant;
use App\Fhir\References;
use App\Fhir\Systems;
use App\Models\AdverseEvent;

/**
 * Source "severity: SERIOUS" is really seriousness (regulatory), not clinical
 * severity, so it goes to AdverseEvent.seriousness. FHIR severity stays empty -
 * we don't have mild/moderate/severe in the source.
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
