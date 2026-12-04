<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * One entry in the append-only regulatory audit trail.
 *
 * @property int $id
 * @property string $recorded_at
 * @property string $caller
 * @property string $action
 * @property string $request_method
 * @property string $request_path
 * @property int $response_status
 * @property string $payload_sha256
 * @property string $previous_hash
 * @property string $entry_hash
 */
final class AuditLog extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'response_status' => 'integer',
    ];

    /**
     * Application-level guard; the database triggers are the second line.
     */
    protected static function booted(): void
    {
        $refuse = static fn () => throw new LogicException('Audit log entries are append-only.');

        self::updating($refuse);
        self::deleting($refuse);
    }
}
