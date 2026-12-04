<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A clinical trial protocol registered in the CTRU portal.
 *
 * @property string $id
 * @property string $protocol_title
 * @property string $sponsor_name
 * @property string $phase
 * @property string $status
 * @property string $ethics_committee_approval_no
 * @property string|null $ctri_registration_id
 * @property int $participating_sites_count
 * @property int $target_enrollment
 */
final class Trial extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $casts = [
        'participating_sites_count' => 'integer',
        'target_enrollment' => 'integer',
    ];

    /** @return HasMany<TrialSubject, $this> */
    public function subjects(): HasMany
    {
        return $this->hasMany(TrialSubject::class);
    }
}
