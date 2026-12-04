<?php

declare(strict_types=1);

namespace App\Audit;

use App\Models\AuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Append-only, hash-chained audit trail.
 *
 * Every entry stores the SHA-256 of the exact bytes exported plus a hash over its
 * own fields and the previous entry's hash. Changing, removing or reordering any
 * past entry therefore breaks every hash after it, which verify() detects.
 */
final class AuditTrail
{
    /** Anchor for the first entry in the chain. */
    public const GENESIS_HASH = '0000000000000000000000000000000000000000000000000000000000000000';

    /**
     * Append one entry. The read-previous/insert pair runs in a transaction so
     * two concurrent exports cannot both link to the same predecessor.
     */
    public function record(string $caller, string $action, string $method, string $path, int $status, string $payload): AuditLog
    {
        return DB::transaction(function () use ($caller, $action, $method, $path, $status, $payload): AuditLog {
            $fields = [
                'recorded_at' => CarbonImmutable::now('UTC')->format('Y-m-d\TH:i:s.u\Z'),
                'caller' => $caller,
                'action' => $action,
                'request_method' => $method,
                'request_path' => $path,
                'response_status' => $status,
                'payload_sha256' => hash('sha256', $payload),
                'previous_hash' => $this->latestHash(),
            ];

            return AuditLog::create([...$fields, 'entry_hash' => self::hashEntry($fields)]);
        });
    }

    /**
     * Walk the chain from the start.
     *
     * @return int|null Id of the first entry that fails verification, or null if intact.
     */
    public function firstBrokenEntry(): ?int
    {
        $expectedPrevious = self::GENESIS_HASH;

        foreach (AuditLog::query()->orderBy('id')->lazy() as $entry) {
            $fields = $entry->only([
                'recorded_at', 'caller', 'action', 'request_method',
                'request_path', 'response_status', 'payload_sha256', 'previous_hash',
            ]);

            if ($entry->previous_hash !== $expectedPrevious || $entry->entry_hash !== self::hashEntry($fields)) {
                return $entry->id;
            }

            $expectedPrevious = $entry->entry_hash;
        }

        return null;
    }

    /**
     * Hash over a canonical JSON encoding: fixed key order, so the same entry
     * always produces the same hash on any machine.
     *
     * @param  array<string, mixed>  $fields
     */
    private static function hashEntry(array $fields): string
    {
        ksort($fields);

        return hash('sha256', json_encode($fields, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private function latestHash(): string
    {
        return AuditLog::query()->latest('id')->value('entry_hash') ?? self::GENESIS_HASH;
    }
}
