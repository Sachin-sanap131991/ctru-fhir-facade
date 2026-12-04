<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

final class ApiDocsTest extends TestCase
{
    #[Test]
    public function the_docs_page_loads_swagger_ui_with_our_spec(): void
    {
        $this->get('/docs')
            ->assertOk()
            ->assertSee('swagger-ui-bundle.js', escape: false)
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
