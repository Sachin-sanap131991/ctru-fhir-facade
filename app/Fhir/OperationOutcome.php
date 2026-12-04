<?php

declare(strict_types=1);

namespace App\Fhir;

/**
 * Builder for FHIR R4 OperationOutcome, the standard FHIR error body.
 *
 * @see https://hl7.org/fhir/R4/operationoutcome.html
 * @see https://hl7.org/fhir/R4/valueset-issue-type.html
 */
final class OperationOutcome
{
    /**
     * @param  string  $code  An issue-type code, e.g. "not-found", "invalid", "login".
     * @param  list<string>  $diagnostics  One issue is emitted per message.
     * @return array<string, mixed>
     */
    public static function error(string $code, array $diagnostics): array
    {
        return [
            'resourceType' => 'OperationOutcome',
            'issue' => array_map(static fn (string $message): array => [
                'severity' => 'error',
                'code' => $code,
                'diagnostics' => $message,
            ], $diagnostics),
        ];
    }

    private function __construct() {}
}
