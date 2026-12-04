<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Yaml\Yaml;
use Tests\FhirTestCase;

final class ApiDocsTest extends FhirTestCase
{
    #[Test]
    public function the_console_shows_the_sae_clock_without_writing_audit_entries(): void
    {
        $this->get('/docs')
            ->assertOk()
            ->assertSee('1 of 2 serious adverse events missed the 24-hour CDSCO window')
            ->assertSee('51.75 h')
            ->assertSee('LATE_DISPATCH')
            ->assertDontSee('MRN-');

        $this->assertDatabaseCount('audit_logs', 0);
    }

    #[Test]
    public function swagger_ui_loads_our_spec(): void
    {
        $this->get('/docs/swagger')
            ->assertOk()
            ->assertSee("url: '/docs/openapi.yaml'", escape: false);
    }

    #[Test]
    public function the_spec_documents_every_fhir_route(): void
    {
        $response = $this->get('/docs/openapi.yaml')->assertOk();
        $spec = Yaml::parse($response->streamedContent());

        $this->assertSame('3.0.3', $spec['openapi']);
        $this->assertEqualsCanonicalizing([
            '/ResearchStudy/{id}',
            '/ResearchSubject',
            '/AdverseEvent/{id}',
            '/ResearchStudy/{id}/$export-ctri',
            '/AdverseEvent/$report-cdsco',
        ], array_keys($spec['paths']));
    }
}
