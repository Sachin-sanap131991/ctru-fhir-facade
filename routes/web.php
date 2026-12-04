<?php

declare(strict_types=1);

use App\Http\Controllers\DocsController;
use Illuminate\Support\Facades\Route;

Route::get('/docs', DocsController::class)->name('docs');

// Plain Swagger UI over the same hand-written spec
Route::view('/docs/swagger', 'swagger')->name('docs.swagger');

Route::get('/docs/openapi.yaml', fn () => response()->file(resource_path('openapi.yaml'), [
    'Content-Type' => 'application/yaml',
]))->name('docs.spec');

Route::redirect('/', '/docs');
