<?php

declare(strict_types=1);

namespace App\Fhir;

/**
 * Builders for FHIR Reference datatypes.
 */
final class References
{
    /**
     * A literal reference to a resource served by this facade, e.g. "ResearchStudy/trial-001".
     *
     * @return array{reference: string}
     */
    public static function to(string $resourceType, string $id): array
    {
        return ['reference' => $resourceType.'/'.$id];
    }

    /**
     * A logical (identifier-only) reference to the trial participant.
     *
     * R4 requires ResearchSubject.individual and AdverseEvent.subject to point at a
     * Patient, but a Patient resource would carry exactly the demographics we must
     * not share. A logical reference satisfies the element without exposing any
     * Patient record: the pseudonymous screening code is the only identity sent.
     *
     * @return array{type: string, identifier: array{system: string, value: string}}
     */
    public static function participant(string $screeningCode): array
    {
        return [
            'type' => 'Patient',
            'identifier' => [
                'system' => Systems::SCREENING_CODE,
                'value' => $screeningCode,
            ],
        ];
    }

    private function __construct() {}
}
