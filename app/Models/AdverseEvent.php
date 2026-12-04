<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * occurred_at / reported_at are left as raw strings on purpose (no datetime
 * cast) so the original offset is kept - see Instant.
 *
 * @property string $id
 * @property string $trial_id
 * @property string $subject_screening_code
 * @property string $event_description
 * @property string $severity
 * @property bool $is_life_threatening
 * @property string|null $occurred_at
 * @property string|null $reported_at
 * @property float|null $statutory_clock_hours
 */
final class AdverseEvent extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $casts = [
        'is_life_threatening' => 'boolean',
        'cdsco_notified' => 'boolean',
        'statutory_clock_hours' => 'float',
    ];

    public function isSerious(): bool
    {
        return strtoupper($this->severity) === 'SERIOUS';
    }
}
