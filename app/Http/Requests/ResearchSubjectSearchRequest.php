<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates `?study=` for ResearchSubject search.
 *
 * Accepts the bare id ("trial-001") or the reference form ("ResearchStudy/trial-001"),
 * both of which FHIR clients send for reference search parameters.
 */
final class ResearchSubjectSearchRequest extends FormRequest
{
    /** FHIR id grammar, optionally prefixed with the resource type. */
    private const STUDY_PATTERN = '/^(ResearchStudy\/)?[A-Za-z0-9\-.]{1,64}$/';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'study' => ['required', 'string', 'regex:'.self::STUDY_PATTERN],
        ];
    }

    public function studyId(): string
    {
        return str_replace('ResearchStudy/', '', $this->string('study')->toString());
    }
}
