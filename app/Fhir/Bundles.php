<?php

declare(strict_types=1);

namespace App\Fhir;

use Illuminate\Support\Str;

/**
 * Builders for FHIR R4 Bundle resources.
 *
 * @see https://hl7.org/fhir/R4/bundle.html
 */
final class Bundles
{
    public function __construct(private readonly string $baseUrl) {}

    /**
     * Search result set (Bundle.type = searchset).
     *
     * @param  list<array<string, mixed>>  $resources  Each must carry resourceType and id.
     * @return array<string, mixed>
     */
    public function searchset(array $resources, string $selfUrl): array
    {
        return [
            'resourceType' => 'Bundle',
            'id' => (string) Str::uuid(),
            'type' => 'searchset',
            'total' => count($resources),
            'link' => [['relation' => 'self', 'url' => $selfUrl]],
            'entry' => array_map(fn (array $resource): array => [
                'fullUrl' => $this->fullUrl($resource),
                'resource' => $resource,
                'search' => ['mode' => 'match'],
            ], $resources),
        ];
    }

    /**
     * Transaction (Bundle.type = transaction) where every entry is a PUT.
     *
     * PUT with a logical id makes the bundle idempotent: the receiving registry can
     * replay the same sync any number of times and converge on the same state.
     *
     * @param  list<array<string, mixed>>  $resources  Each must carry resourceType and id.
     * @return array<string, mixed>
     */
    public function transaction(array $resources): array
    {
        return [
            'resourceType' => 'Bundle',
            'id' => (string) Str::uuid(),
            'type' => 'transaction',
            'timestamp' => now()->toIso8601String(),
            'entry' => array_map(fn (array $resource): array => [
                'fullUrl' => $this->fullUrl($resource),
                'resource' => $resource,
                'request' => [
                    'method' => 'PUT',
                    'url' => $resource['resourceType'].'/'.$resource['id'],
                ],
            ], $resources),
        ];
    }

    /**
     * @param  array<string, mixed>  $resource
     */
    private function fullUrl(array $resource): string
    {
        return sprintf('%s/%s/%s', $this->baseUrl, $resource['resourceType'], $resource['id']);
    }
}
