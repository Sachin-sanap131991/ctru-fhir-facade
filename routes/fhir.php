<?php

declare(strict_types=1);

use App\Http\Controllers\Fhir\AdverseEventController;
use App\Http\Controllers\Fhir\ResearchStudyController;
use App\Http\Controllers\Fhir\ResearchSubjectController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| FHIR R4 facade (prefix: /fhir)
|--------------------------------------------------------------------------
|
| Read endpoints are open; regulatory exports go through the audit interceptor,
| whose argument is the action name written to the audit trail.
|
*/

// Operation routes are declared before "{id}" routes so "$report-cdsco" is never read as an id.
Route::post('AdverseEvent/$report-cdsco', [AdverseEventController::class, 'reportCdsco'])
    ->middleware('audit.regulatory:cdsco.sae-report');

Route::get('AdverseEvent/{adverseEvent}', [AdverseEventController::class, 'show']);

Route::get('ResearchStudy/{trial}', [ResearchStudyController::class, 'show']);

Route::get('ResearchStudy/{trial}/$export-ctri', [ResearchStudyController::class, 'exportCtri'])
    ->middleware('audit.regulatory:ctri.export');

Route::get('ResearchSubject', [ResearchSubjectController::class, 'search']);
