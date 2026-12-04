<?php

declare(strict_types=1);

namespace App\Http\Controllers\Fhir;

use App\Fhir\Bundles;
use App\Fhir\Mappers\ResearchSubjectMapper;
use App\Http\Requests\ResearchSubjectSearchRequest;
use App\Http\Responses\FhirResponse;
use App\Models\TrialSubject;

final class ResearchSubjectController
{
    /**
     * GET /fhir/ResearchSubject?study={id}
     *
     * Standard FHIR search semantics: an unknown study yields an empty searchset
     * (total 0), not a 404. Only a missing or malformed parameter is an error.
     */
    public function search(ResearchSubjectSearchRequest $request, ResearchSubjectMapper $mapper, Bundles $bundles): FhirResponse
    {
        $subjects = TrialSubject::query()
            ->shareable()
            ->where('trial_id', $request->studyId())
            ->orderBy('subject_screening_code')
            ->get();

        return FhirResponse::of($bundles->searchset(
            $subjects->map($mapper->toFhir(...))->all(),
            $request->fullUrl(),
        ));
    }
}
