<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Loads the CRMS fixture file (database/seeders/data/crms_seed.json) as-is.
 * Idempotent (insertOrIgnore), so it is safe to run on every container start.
 *
 * The seed mirrors the hospital's internal store, so every column is imported,
 * including the direct identifier. Filtering happens at the facade, not here.
 */
final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array{trials: list<array<string, mixed>>, trial_subjects: list<array<string, mixed>>, adverse_events: list<array<string, mixed>>} $seed */
        $seed = File::json(database_path('seeders/data/crms_seed.json'), JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($seed): void {
            DB::table('trials')->insertOrIgnore($seed['trials']);
            DB::table('trial_subjects')->insertOrIgnore($seed['trial_subjects']);
            DB::table('adverse_events')->insertOrIgnore($seed['adverse_events']);
        });
    }
}
