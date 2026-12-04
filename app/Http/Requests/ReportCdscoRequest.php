<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Input of the $report-cdsco operation: a FHIR Parameters resource naming the event.
 *
 *   {
 *     "resourceType": "Parameters",
 *     "parameter": [
 *       { "name": "adverseEvent", "valueReference": { "reference": "AdverseEvent/ae-902" } }
 *     ]
 *   }
 */
final class ReportCdscoRequest extends FormRequest
{
    private const REFERENCE_PATTERN = '/^AdverseEvent\/[A-Za-z0-9\-.]{1,64}$/';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'resourceType' => ['required', 'in:Parameters'],
            'parameter' => ['required', 'array', 'size:1'],
            'parameter.0.name' => ['required', 'in:adverseEvent'],
            'parameter.0.valueReference.reference' => ['required', 'string', 'regex:'.self::REFERENCE_PATTERN],
        ];
    }

    public function adverseEventId(): string
    {
        $reference = $this->string('parameter.0.valueReference.reference')->toString();

        return substr($reference, strlen('AdverseEvent/'));
    }
}
