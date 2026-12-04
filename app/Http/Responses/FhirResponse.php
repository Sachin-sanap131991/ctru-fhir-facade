<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;

/**
 * JSON response with the FHIR media type.
 *
 * Slashes are not escaped so URLs and references stay readable, and zero
 * fractions are kept so decimals such as 24.0 stay decimals.
 */
final class FhirResponse extends JsonResponse
{
    public const CONTENT_TYPE = 'application/fhir+json; charset=utf-8';

    private const FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_PRETTY_PRINT;

    /**
     * @param  array<string, mixed>  $resource
     * @param  array<string, string>  $headers
     */
    public static function of(array $resource, int $status = 200, array $headers = []): self
    {
        return new self($resource, $status, ['Content-Type' => self::CONTENT_TYPE, ...$headers], self::FLAGS);
    }
}
