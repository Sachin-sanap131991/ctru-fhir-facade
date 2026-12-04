<?php

declare(strict_types=1);

namespace App\Fhir\Mappers;

use App\Fhir\References;
use App\Fhir\Systems;
use App\Fhir\Terminology\SubjectStatus;
use App\Models\TrialSubject;

/**
 * Screening code is used as both id and identifier - it's the only identity
 * of a participant that goes out. Expects subjects loaded via shareable().
 */
final class ResearchSubjectMapper
{
    /**
     * @return array<string, mixed>
     */
    public function toFhir(TrialSubject $subject): array
    {
        return [
            'resourceType' => 'ResearchSubject',
            'id' => $subject->subject_screening_code,
            'extension' => [[
                'url' => Systems::EXT_SITE_INSTITUTION,
                'valueString' => $subject->site_institution,
            ]],
            'identifier' => [[
                'use' => 'official',
                'type' => ['text' => 'Subject Screening Code'],
                'system' => Systems::SCREENING_CODE,
                'value' => $subject->subject_screening_code,
            ]],
            'status' => SubjectStatus::fromInternal($subject->status)->fhirCode(),
            'period' => ['start' => $subject->enrollment_date],
            'study' => References::to('ResearchStudy', $subject->trial_id),
            'individual' => References::participant($subject->subject_screening_code),
        ];
    }
}
