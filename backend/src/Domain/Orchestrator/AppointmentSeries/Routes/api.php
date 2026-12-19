<?php

declare(strict_types=1);

use Domain\Orchestrator\AppointmentSeries\Controllers\AppointmentSeriesController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:api', 'tenant'])->prefix('schedule')->group(function (): void {
    Route::post('appointments/series', [AppointmentSeriesController::class, 'store']);
    Route::post('series/{id}/cancel', [AppointmentSeriesController::class, 'cancel'])->whereNumber('id');
});
