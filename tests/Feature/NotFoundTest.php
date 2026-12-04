<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\FhirTestCase;

/**
 * Required test 3: unknown resources return 404 with a FHIR OperationOutcome.
 */
final class NotFoundTest extends FhirTestCase
{
    #[Test]
    public function a_non_existent_study_returns_a_404_operation_outcome(): void
    {
        $this->getJson('/fhir/ResearchStudy/trial-999')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/fhir+json; charset=utf-8')
            ->assertExactJson([
                'resourceType' => 'OperationOutcome',
                'issue' => [[
                    'severity' => 'error',
                    'code' => 'not-found',
                    'diagnostics' => 'Resource not found: ResearchStudy/trial-999',
                ]],
            ]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unknownResources(): iterable
    {
        yield 'adverse event' => ['/fhir/AdverseEvent/ae-999'];
        yield 'unknown resource type' => ['/fhir/Patient/SCR-PUNE-0101'];
    }

    #[Test]
    #[DataProvider('unknownResources')]
    public function other_unknown_resources_also_return_operation_outcomes(string $uri): void
    {
        $this->getJson($uri)
            ->assertNotFound()
            ->assertJsonPath('resourceType', 'OperationOutcome')
            ->assertJsonPath('issue.0.code', 'not-found');
    }

    #[Test]
    public function exporting_a_non_existent_study_is_still_audited(): void
    {
        $this->exportToCtri('trial-999')
            ->assertNotFound()
            ->assertJsonPath('resourceType', 'OperationOutcome');

        $this->assertDatabaseHas('audit_logs', ['action' => 'ctri.export', 'response_status' => 404]);
    }
}
