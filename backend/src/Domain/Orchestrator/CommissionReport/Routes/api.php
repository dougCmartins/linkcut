<?php

declare(strict_types=1);

use Domain\Orchestrator\CommissionReport\Controllers\CommissionReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:api', 'tenant'])->prefix('finance/commission')->group(function (): void {
    Route::get('report', [CommissionReportController::class, 'index'])->name('commission.own.report');
    // "Filial anterior" (docs/decisoes/0003 P4): a barber's open commissions at the units they left.
    Route::get('previous-units', [CommissionReportController::class, 'previousUnits'])->name('commission.own.previous-units');
});

Route::middleware(['auth:api', 'tenant', 'throttle:reports'])
    ->post('finance/commission/report', [CommissionReportController::class, 'store']);
