<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A participant enrolled in a trial.
 *
 * Privacy (DPDP Act 2023): the row holds `hospital_patient_id`, a direct identifier
 * that must never leave the hospital. Two independent guards keep it in:
 *   1. Allow-list: external code reads subjects only through `scopeShareable()`,
 *      which selects SHAREABLE_COLUMNS, so the value is never even loaded.
 *   2. Deny-list backstop: `$hidden` drops it from any accidental toArray()/toJson().
 *
 * @property string $trial_id
 * @property string $subject_screening_code
 * @property string $enrollment_date
 * @property string $status
 * @property string $site_institution
 */
final class TrialSubject extends Model
{
    /**
     * The only columns allowed to cross the facade boundary.
     *
     * `gender` and `birth_year` are deliberately excluded (data minimisation):
     * no endpoint needs them, and with a small site cohort they can re-identify.
     */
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
     * Restrict the query to columns that are safe to expose externally.
     *
     * @param  Builder<self>  $query
     */
    public function scopeShareable(Builder $query): void
    {
        $query->select(self::SHAREABLE_COLUMNS);
    }
}
