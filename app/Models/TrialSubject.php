<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * hospital_patient_id is the real MRN and must never leave the hospital (DPDP).
 * Anything external goes through shareable(), so that column is never loaded.
 * $hidden is just a safety net in case someone serialises the model directly.
 *
 * @property string $trial_id
 * @property string $subject_screening_code
 * @property string $enrollment_date
 * @property string $status
 * @property string $site_institution
 */
final class TrialSubject extends Model
{
    // gender + birth_year left out on purpose: nothing needs them, and in a small
    // site cohort the two together are enough to identify someone.
    public const SHAREABLE_COLUMNS = [
        'trial_id',
        'subject_screening_code',
        'enrollment_date',
        'status',
        'site_institution',
    ];

    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $hidden = ['hospital_patient_id', 'gender', 'birth_year'];

    /**
     * @param  Builder<self>  $query
     */
    public function scopeShareable(Builder $query): void
    {
        $query->select(self::SHAREABLE_COLUMNS);
    }
}
