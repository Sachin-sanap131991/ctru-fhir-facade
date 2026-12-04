<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | FHIR server base URL
    |--------------------------------------------------------------------------
    |
    | Used to build absolute `fullUrl` values in Bundles. In production this is
    | the public address of the facade as seen by CTRI / CDSCO.
    |
    */

    'base_url' => rtrim((string) env('FHIR_BASE_URL', rtrim((string) env('APP_URL', 'http://localhost:8000'), '/').'/fhir'), '/'),

    /*
    |--------------------------------------------------------------------------
    | Caller identity header
    |--------------------------------------------------------------------------
    |
    | Regulatory exports must name who asked for them (audit requirement). In
    | this assessment the identity is a plain header; in production it would be
    | taken from a verified credential (mTLS client certificate or OAuth token).
    |
    */

    'caller_header' => 'X-Caller-Id',

    /*
    |--------------------------------------------------------------------------
    | SAE statutory reporting window
    |--------------------------------------------------------------------------
    |
    | NDCT Rules 2019: a Serious Adverse Event must be reported within 24 hours
    | of occurrence. Kept in config so a rule change is not a code change.
    |
    */

    'sae_reporting_window_hours' => 24,

];
