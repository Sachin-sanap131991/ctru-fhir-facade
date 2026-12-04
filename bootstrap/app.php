<?php

declare(strict_types=1);

use App\Exceptions\FhirExceptionRenderer;
use App\Http\Middleware\AuditRegulatoryExport;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('api')->prefix('fhir')->group(base_path('routes/fhir.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'audit.regulatory' => AuditRegulatoryExport::class,
        ]);

        // Audit wraps model binding so failed exports (e.g. unknown study) are logged too.
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: AuditRegulatoryExport::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(new FhirExceptionRenderer);
    })->create();
