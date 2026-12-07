<?php

declare(strict_types=1);

use Domain\Orchestrator\StaffAgenda\Controllers\StaffAgendaController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:api', 'tenant'])->prefix('schedule')->group(function (): void {
    Route::get('requests', [StaffAgendaController::class, 'requests']);
    Route::get('today', [StaffAgendaController::class, 'today']);
});
