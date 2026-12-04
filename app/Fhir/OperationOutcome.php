<?php

declare(strict_types=1);

namespace App\Fhir;

final class OperationOutcome
{
    /**
     * @param  string  $code  issue-type code (not-found, invalid, login...)
     * @param  list<string>  $diagnostics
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
