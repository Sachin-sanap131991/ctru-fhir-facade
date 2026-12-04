<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Audit\AuditTrail;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;

final class AuditLogController
{
    /**
     * Latest audit entries for the docs page, plus a fresh check of the hash chain.
     * Read-only: looking at the log doesn't add to it.
     */
    public function __invoke(AuditTrail $auditTrail): JsonResponse
    {
        return response()->json([
            'total' => AuditLog::query()->count(),
            'broken_at' => $auditTrail->firstBrokenEntry(),
            'entries' => AuditLog::query()->latest('id')->limit(50)->get(),
        ]);
    }
}
