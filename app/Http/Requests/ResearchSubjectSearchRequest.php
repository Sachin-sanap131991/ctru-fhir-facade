<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * ?study= takes either "trial-001" or "ResearchStudy/trial-001".
 */
final class ResearchSubjectSearchRequest extends FormRequest
{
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
