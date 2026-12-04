<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\FhirTestCase;

/**
 * Shape of the FHIR resources: required elements, terminology and references.
 */
final class FhirResourceTest extends FhirTestCase
{
    #[Test]
    public function a_trial_maps_to_a_research_study(): void
    {
        $this->getJson('/fhir/ResearchStudy/trial-001')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/fhir+json; charset=utf-8')
            ->assertJsonPath('resourceType', 'ResearchStudy')
            ->assertJsonPath('id', 'trial-001')
            ->assertJsonPath('status', 'active')
            ->assertJsonPath('phase.coding.0.system', 'http://terminology.hl7.org/CodeSystem/research-study-phase')
            ->assertJsonPath('phase.coding.0.code', 'phase-3')
            ->assertJsonPath('identifier.0.value', 'CTRI/2026/03/089412')
            ->assertJsonPath('identifier.1.value', 'EC/GMC-PUNE/2026/044')
            ->assertJsonPath('sponsor.display', 'Maharashtra State Health Research Council')
            ->assertJsonPath('enrollment.0.reference', '#target-enrollment')
            ->assertJsonPath('contained.0.quantity', 450);
    }

    #[Test]
    public function an_approved_phase_ii_trial_maps_its_status_and_phase(): void
    {
        $this->getJson('/fhir/ResearchStudy/trial-002')
            ->assertOk()
            ->assertJsonPath('status', 'approved')
            ->assertJsonPath('phase.coding.0.code', 'phase-2');
    }

    #[Test]
    public function subjects_are_returned_as_a_searchset_bundle(): void
    {
        $this->getJson('/fhir/ResearchSubject?study=trial-001')
            ->assertOk()
            ->assertJsonPath('resourceType', 'Bundle')
            ->assertJsonPath('type', 'searchset')
            ->assertJsonPath('total', 2)
            ->assertJsonPath('entry.0.search.mode', 'match')
            ->assertJsonPath('entry.0.resource.resourceType', 'ResearchSubject')
            ->assertJsonPath('entry.0.resource.status', 'on-study')
            ->assertJsonPath('entry.0.resource.study.reference', 'ResearchStudy/trial-001')
            ->assertJsonPath('entry.0.resource.individual.type', 'Patient');
    }

    #[Test]
    public function the_study_parameter_accepts_the_reference_form(): void
    {
        $this->getJson('/fhir/ResearchSubject?study=ResearchStudy/trial-002')
            ->assertOk()
            ->assertJsonPath('total', 1);
    }

    #[Test]
    public function an_unknown_study_yields_an_empty_searchset(): void
    {
        $this->getJson('/fhir/ResearchSubject?study=trial-999')
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonPath('entry', []);
    }

    #[Test]
    public function a_missing_study_parameter_is_a_400_operation_outcome(): void
    {
        $this->getJson('/fhir/ResearchSubject')
            ->assertBadRequest()
            ->assertJsonPath('resourceType', 'OperationOutcome')
            ->assertJsonPath('issue.0.code', 'invalid');
    }

    #[Test]
    public function an_adverse_event_links_to_its_study_and_pseudonymous_subject(): void
    {
        $this->getJson('/fhir/AdverseEvent/ae-901')
            ->assertOk()
            ->assertJsonPath('resourceType', 'AdverseEvent')
            ->assertJsonPath('actuality', 'actual')
            ->assertJsonPath('study.0.reference', 'ResearchStudy/trial-001')
            ->assertJsonPath('subject.identifier.value', 'SCR-PUNE-0101')
            ->assertJsonPath('seriousness.coding.0.code', 'SeriousIsLifeThreatening')
            ->assertJsonPath('date', '2026-03-12T14:30:00+00:00')
            ->assertJsonPath('recordedDate', '2026-03-12T20:15:00+00:00');
    }

    #[Test]
    public function the_ctri_export_is_a_transaction_bundle_with_site_enrollment(): void
    {
        $bundle = $this->exportToCtri('trial-001')->assertOk()->json();

        $this->assertSame('transaction', $bundle['type']);

        $byType = collect($bundle['entry'])->groupBy('resource.resourceType');
        $study = $byType['ResearchStudy'][0]['resource'];
        $siteGroup = $byType['Group'][0]['resource'];
        $location = $byType['Location'][0]['resource'];

        $this->assertSame('PUT', $byType['ResearchStudy'][0]['request']['method']);
        $this->assertSame('phase-3', $study['phase']['coding'][0]['code']);
        $this->assertSame('Location/'.$location['id'], $study['site'][0]['reference']);
        $this->assertContains(['reference' => 'Group/'.$siteGroup['id']], $study['enrollment']);
        $this->assertSame('BJ Government Medical College, Pune', $location['name']);
        $this->assertTrue($siteGroup['actual']);
        $this->assertSame(2, $siteGroup['quantity']);
        $this->assertArrayNotHasKey('ResearchSubject', $byType->all(), 'Only aggregate counts may be sent to CTRI.');
    }
}
