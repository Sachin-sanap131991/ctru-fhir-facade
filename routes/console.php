<?php

declare(strict_types=1);

use App\Audit\AuditTrail;
use Illuminate\Support\Facades\Artisan;

Artisan::command('audit:verify', function (AuditTrail $auditTrail): int {
    $broken = $auditTrail->firstBrokenEntry();

    if ($broken !== null) {
        $this->error("Audit chain broken at entry #{$broken}.");

        return self::FAILURE;
    }

    $this->info('Audit chain intact.');

    return self::SUCCESS;
})->purpose('Recompute the audit hash chain and report the first tampered entry');
