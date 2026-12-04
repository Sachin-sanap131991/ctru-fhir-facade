<?php

declare(strict_types=1);

namespace App\Services\Ctri;

use App\Fhir\Bundles;
use App\Fhir\Mappers\ResearchStudyMapper;
use App\Fhir\References;
use App\Models\Trial;

/**
 * Assembles the CTRI registry synchronisation payload for one trial.
 *
 * Transaction Bundle contents:
 *   - ResearchStudy: title, status, phase, sponsor, CTRI and ethics approval
 *     identifiers, target enrollment, declared site count;
 *   - one Location per enrolling site;
 *   - one Group per site with the actual number of subjects enrolled there.
 *
 * Only aggregate counts leave the system; no participant-level data is included.
 */
final readonly class CtriRegistrationBundleBuilder
{
    public function __construct(
        private ResearchStudyMapper $studyMapper,
        private Bundles $bundles,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(Trial $trial): array
    {
        $study = $this->studyMapper->toFhir($trial);
        $sites = [];

        foreach ($this->enrollmentBySite($trial) as $siteName => $enrolled) {
            $location = $this->location($siteName);
            $group = $this->siteEnrollment($trial, $location, $enrolled);

            $study['site'][] = References::to('Location', $location['id']);
            $study['enrollment'][] = References::to('Group', $group['id']);
            array_push($sites, $location, $group);
        }

        return $this->bundles->transaction([$study, ...$sites]);
    }

    /**
     * Aggregated in SQL so individual subject rows are never loaded.
     *
     * @return array<string, int> Site name → enrolled subject count.
     */
    private function enrollmentBySite(Trial $trial): array
    {
        return $trial->subjects()
            ->toBase()
            ->selectRaw('site_institution, COUNT(*) AS enrolled')
            ->groupBy('site_institution')
            ->orderBy('site_institution')
            ->pluck('enrolled', 'site_institution')
            ->map(static fn (mixed $count): int => (int) $count)
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function location(string $siteName): array
    {
        return [
            'resourceType' => 'Location',
            'id' => $this->siteId($siteName),
            'status' => 'active',
            'name' => $siteName,
        ];
    }

    /**
     * @param  array<string, mixed>  $location
     * @return array<string, mixed>
     */
    private function siteEnrollment(Trial $trial, array $location, int $enrolled): array
    {
        return [
            'resourceType' => 'Group',
            'id' => $trial->id.'-'.$location['id'],
            'type' => 'person',
            'actual' => true,
            'name' => 'Enrolled at '.$location['name'],
            'quantity' => $enrolled,
            'characteristic' => [[
                'code' => ['text' => 'Enrollment site'],
                'valueReference' => References::to('Location', $location['id']),
                'exclude' => false,
            ]],
        ];
    }

    /**
     * Stable id derived from the site name. Hashed because FHIR ids are capped at
     * 64 characters and institution names are longer than that.
     */
    private function siteId(string $siteName): string
    {
        return 'site-'.substr(hash('sha256', $siteName), 0, 16);
    }
}
