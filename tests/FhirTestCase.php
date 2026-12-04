<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

/**
 * Base for HTTP tests: fresh in-memory database loaded with the CRMS seed file.
 */
abstract class FhirTestCase extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * POST /fhir/AdverseEvent/$report-cdsco for one event, as an identified caller.
     */
    protected function reportToCdsco(string $adverseEventId, string $caller = 'cdsco-dispatcher'): TestResponse
    {
        return $this->postJson('/fhir/AdverseEvent/$report-cdsco', [
            'resourceType' => 'Parameters',
            'parameter' => [[
                'name' => 'adverseEvent',
                'valueReference' => ['reference' => 'AdverseEvent/'.$adverseEventId],
            ]],
        ], ['X-Caller-Id' => $caller]);
    }

    /**
     * GET /fhir/ResearchStudy/{id}/$export-ctri, as an identified caller.
     */
    protected function exportToCtri(string $trialId, string $caller = 'ctri-sync'): TestResponse
    {
        return $this->getJson("/fhir/ResearchStudy/{$trialId}/\$export-ctri", ['X-Caller-Id' => $caller]);
    }

    /**
     * Value of a named entry in a FHIR Parameters resource.
     *
     * @param  array<string, mixed>  $parameters
     */
    protected static function parameter(array $parameters, string $name): mixed
    {
        foreach ($parameters['parameter'] as $parameter) {
            if ($parameter['name'] === $name) {
                unset($parameter['name']);

                return reset($parameter);
            }
        }

        return null;
    }
}
