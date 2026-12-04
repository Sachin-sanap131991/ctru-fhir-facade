<?php

declare(strict_types=1);

namespace App\Http\Controllers\Fhir;

use App\Fhir\Mappers\AdverseEventMapper;
use App\Http\Requests\ReportCdscoRequest;
use App\Http\Responses\FhirResponse;
use App\Models\AdverseEvent;
use App\Services\Cdsco\CdscoSaeReporter;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class AdverseEventController
{
    /**
     * GET /fhir/AdverseEvent/{id}
     */
    public function show(AdverseEvent $adverseEvent, AdverseEventMapper $mapper): FhirResponse
    {
        return FhirResponse::of($mapper->toFhir($adverseEvent));
    }

    /**
     * POST /fhir/AdverseEvent/$report-cdsco (audited)
     */
    public function reportCdsco(ReportCdscoRequest $request, CdscoSaeReporter $reporter): FhirResponse
    {
        $id = $request->adverseEventId();
        $event = AdverseEvent::query()->find($id)
            ?? throw new NotFoundHttpException("Resource not found: AdverseEvent/{$id}");

        return FhirResponse::of($reporter->report($event));
    }
}
