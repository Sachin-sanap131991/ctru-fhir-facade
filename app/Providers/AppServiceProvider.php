<?php

declare(strict_types=1);

namespace App\Providers;

use App\Fhir\Bundles;
use App\Services\Cdsco\SaeReportingClock;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    /**
     * Inject configuration into services so they stay plain, testable classes.
     */
    public function register(): void
    {
        $this->app->when(Bundles::class)
            ->needs('$baseUrl')
            ->giveConfig('fhir.base_url');

        $this->app->when(SaeReportingClock::class)
            ->needs('$windowHours')
            ->giveConfig('fhir.sae_reporting_window_hours');
    }
}
