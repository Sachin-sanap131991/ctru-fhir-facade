<?php

declare(strict_types=1);

namespace App\Http\Controllers\Fhir;

use App\Fhir\Mappers\ResearchStudyMapper;
use App\Http\Responses\FhirResponse;
use App\Models\Trial;
use App\Services\Ctri\CtriRegistrationBundleBuilder;

final class ResearchStudyController
{
    /**
     * GET /fhir/ResearchStudy/{id}
     */
    public function show(Trial $trial, ResearchStudyMapper $mapper): FhirResponse
    {
        return FhirResponse::of($mapper->toFhir($trial));
    }

    /**
     * GET /fhir/ResearchStudy/{id}/$export-ctri (audited)
     */
    public function exportCtri(Trial $trial, CtriRegistrationBundleBuilder $builder): FhirResponse
    {
        return FhirResponse::of($builder->build($trial));
    }
}
