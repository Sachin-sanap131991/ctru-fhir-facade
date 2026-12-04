<?php

declare(strict_types=1);

namespace App\Audit;

use App\Models\AuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Append-only audit log with a hash chain.
 *
 * entry_hash = sha256(fields + previous entry_hash), so editing or deleting any
 * old row breaks every hash after it. firstBrokenEntry() walks the chain.
 */
final class AuditTrail
{
    public const GENESIS_HASH = '0000000000000000000000000000000000000000000000000000000000000000';

    /**
     * Wrapped in a transaction so two exports at the same time can't both chain
     * off the same previous entry.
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
     * @return int|null id of the first bad entry, null if the chain is fine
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
     * Keys sorted first so the hash doesn't depend on field order.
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
