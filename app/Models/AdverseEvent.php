<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * An adverse event reported against a trial subject.
 *
 * The subject is referenced only by pseudonymous screening code, never by an
 * internal or hospital identifier. `occurred_at` / `reported_at` are kept as raw
 * ISO-8601 strings on purpose; see SaeReportingClock for how they are parsed.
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
