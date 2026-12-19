<?php

declare(strict_types=1);

use Domain\Orchestrator\CreateAppointment\Controllers\CreateAppointmentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:api', 'tenant'])->prefix('schedule')->group(function (): void {
    Route::get('free-times', [CreateAppointmentController::class, 'freeTimes']);
    Route::get('clients', [CreateAppointmentController::class, 'clients']);
    Route::post('appointments', [CreateAppointmentController::class, 'store']);
});
