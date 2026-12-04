<?php

declare(strict_types=1);

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DocsController;
use Illuminate\Support\Facades\Route;

Route::get('/docs', DocsController::class)->name('docs');
Route::get('/docs/audit-log', AuditLogController::class)->name('docs.audit');

Route::redirect('/', '/docs');
