<?php

declare(strict_types=1);

namespace App\Fhir\Mappers;

use App\Fhir\Systems;
use App\Fhir\Terminology\StudyPhase;
use App\Fhir\Terminology\StudyStatus;
use App\Models\Trial;

/**
 * Trial protocol → FHIR R4 ResearchStudy.
 *
 * @see https://hl7.org/fhir/R4/researchstudy.html
 */
final class ResearchStudyMapper
{
    /** Local id of the contained Group that carries the target enrollment. */
    private const TARGET_ENROLLMENT_ID = 'target-enrollment';

    /**
     * @return array<string, mixed>
     */
    public function toFhir(Trial $trial): array
    {
        $phase = StudyPhase::fromInternal($trial->phase);

        return [
            'resourceType' => 'ResearchStudy',
            'id' => $trial->id,
            // R4 models enrollment as Reference(Group). A contained Group keeps the
            // target figure inside this resource, so the reference never dangles.
            'contained' => [[
                'resourceType' => 'Group',
                'id' => self::TARGET_ENROLLMENT_ID,
                'type' => 'person',
                'actual' => false,
                'name' => 'Target enrollment',
                'quantity' => $trial->target_enrollment,
            ]],
            'extension' => [[
                'url' => Systems::EXT_PARTICIPATING_SITES,
                'valueInteger' => $trial->participating_sites_count,
            ]],
            'identifier' => $this->identifiers($trial),
            'title' => $trial->protocol_title,
            'status' => StudyStatus::fromInternal($trial->status)->fhirCode(),
            'phase' => [
                'coding' => [[
                    'system' => Systems::STUDY_PHASE,
                    'code' => $phase->fhirCode(),
                    'display' => $phase->display(),
                ]],
                'text' => $trial->phase,
            ],
            'enrollment' => [['reference' => '#'.self::TARGET_ENROLLMENT_ID]],
            'sponsor' => ['display' => $trial->sponsor_name],
        ];
    }

    /**
     * CTRI registration (when present) and the ethics committee approval number.
     *
     * @return list<array<string, mixed>>
     */
    private function identifiers(Trial $trial): array
    {
        $identifiers = [];

        if ($trial->ctri_registration_id !== null) {
            $identifiers[] = [
                'use' => 'official',
                'type' => ['text' => 'CTRI Registration Number'],
                'system' => Systems::CTRI_REGISTRATION,
                'value' => $trial->ctri_registration_id,
            ];
        }

        $identifiers[] = [
            'use' => 'secondary',
            'type' => ['text' => 'Ethics Committee Approval Number'],
            'system' => Systems::ETHICS_APPROVAL,
            'value' => $trial->ethics_committee_approval_no,
        ];

        return $identifiers;
    }
}
