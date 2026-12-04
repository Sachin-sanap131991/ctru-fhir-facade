<?php

declare(strict_types=1);

namespace App\Fhir;

final class References
{
    /**
     * @return array{reference: string}
     */
    public static function to(string $resourceType, string $id): array
    {
        return ['reference' => $resourceType.'/'.$id];
    }

    /**
     * R4 wants a Patient for ResearchSubject.individual / AdverseEvent.subject, but we
     * don't expose Patient at all. So this is an identifier-only (logical) reference
     * using the screening code.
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
