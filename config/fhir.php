<?php

declare(strict_types=1);

return [

    // used for Bundle fullUrl values
    'base_url' => rtrim((string) env('FHIR_BASE_URL', rtrim((string) env('APP_URL', 'http://localhost:8000'), '/').'/fhir'), '/'),

    // Who's calling, for the audit log. Plain header for now - in prod this
    // should come from mTLS / OAuth instead.
    'caller_header' => 'X-Caller-Id',

    // NDCT Rules 2019: SAE must be reported within 24h
    'sae_reporting_window_hours' => 24,

];
