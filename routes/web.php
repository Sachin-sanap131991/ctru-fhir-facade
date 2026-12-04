<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// Swagger UI over the hand-written spec in resources/openapi.yaml
Route::view('/docs', 'docs')->name('docs');

Route::get('/docs/openapi.yaml', fn () => response()->file(resource_path('openapi.yaml'), [
    'Content-Type' => 'application/yaml',
]))->name('docs.spec');

Route::redirect('/', '/docs');
