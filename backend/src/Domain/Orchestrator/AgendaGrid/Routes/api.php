<?php

declare(strict_types=1);

use Domain\Orchestrator\AgendaGrid\Controllers\AgendaGridController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:api', 'tenant'])->prefix('schedule')->group(function (): void {
    Route::get('grid', [AgendaGridController::class, 'show']);
});
