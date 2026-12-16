<?php

declare(strict_types=1);

use Domain\Orchestrator\ServiceStaff\Controllers\ServiceStaffController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:api', 'tenant'])->prefix('team/service-staff')->group(function (): void {
    Route::get('/', [ServiceStaffController::class, 'index']);
    Route::put('{serviceId}', [ServiceStaffController::class, 'update'])->whereNumber('serviceId');
});
