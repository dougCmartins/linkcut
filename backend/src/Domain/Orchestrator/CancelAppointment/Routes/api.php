<?php

declare(strict_types=1);

use Domain\Orchestrator\CancelAppointment\Controllers\CancelAppointmentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:api', 'tenant'])->prefix('schedule/requests/{id}')->whereNumber('id')->group(function (): void {
    Route::post('cancel', [CancelAppointmentController::class, 'cancel']);
});
