<?php

use App\Http\Controllers\Api\SimpegImportController;
use App\Http\Middleware\AuthenticateSimpegIntegration;
use Illuminate\Support\Facades\Route;

Route::post('integrations/simpeg/imports', [SimpegImportController::class, 'store'])
    ->middleware([AuthenticateSimpegIntegration::class, 'throttle:20,1'])
    ->name('integrations.simpeg.imports.store');
