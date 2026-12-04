<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\TrialSubject;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\FhirTestCase;

/**
 * Required test 1: `hospital_patient_id` never appears in serialized FHIR output.
 *
 * The check runs on raw response bodies, not decoded arrays, so a leak in any
 * nested field, extension, reference or header-like string is caught.
 */
final class DataMaskingTest extends FhirTestCase
{
    #[Test]
    public function no_endpoint_leaks_hospital_patient_ids(): void
    {
        $responses = [
            $this->getJson('/fhir/ResearchStudy/trial-001'),
            $this->getJson('/fhir/ResearchStudy/trial-002'),
            $this->getJson('/fhir/ResearchSubject?study=trial-001'),
            $this->getJson('/fhir/ResearchSubject?study=trial-002'),
            $this->getJson('/fhir/AdverseEvent/ae-901'),
            $this->getJson('/fhir/AdverseEvent/ae-902'),
            $this->exportToCtri('trial-001'),
            $this->exportToCtri('trial-002'),
            $this->reportToCdsco('ae-901'),
            $this->reportToCdsco('ae-902'),
        ];

        $forbidden = ['hospital_patient_id', 'MRN-', ...$this->allHospitalPatientIds()];

        foreach ($responses as $response) {
            $response->assertOk();
            $body = $response->getContent();

            foreach ($forbidden as $needle) {
                $this->assertStringNotContainsString($needle, $body);
            }
        }
    }

    #[Test]
    public function subjects_are_identified_only_by_their_screening_code(): void
    {
        $entries = $this->getJson('/fhir/ResearchSubject?study=trial-001')->assertOk()->json('entry');

        $this->assertCount(2, $entries);

        foreach ($entries as $entry) {
            $subject = $entry['resource'];
            $code = $subject['identifier'][0]['value'];

            $this->assertMatchesRegularExpression('/^SCR-/', $code);
            $this->assertCount(1, $subject['identifier']);
            $this->assertSame($code, $subject['id']);
            $this->assertSame($code, $subject['individual']['identifier']['value']);
        }
    }

    #[Test]
    public function the_shareable_scope_never_loads_direct_identifiers_or_demographics(): void
    {
        $attributes = TrialSubject::query()->shareable()->firstOrFail()->getAttributes();

        $this->assertArrayNotHasKey('hospital_patient_id', $attributes);
        $this->assertArrayNotHasKey('gender', $attributes);
        $this->assertArrayNotHasKey('birth_year', $attributes);
    }

    /**
     * @return list<string>
     */
    private function allHospitalPatientIds(): array
    {
        $ids = DB::table('trial_subjects')->pluck('hospital_patient_id')->all();
        $this->assertNotEmpty($ids, 'Seed must contain direct identifiers for this test to be meaningful.');

        return $ids;
    }
}
