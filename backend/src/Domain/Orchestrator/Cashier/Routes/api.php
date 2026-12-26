<?php

declare(strict_types=1);

use Domain\Orchestrator\Cashier\Controllers\CashierController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:api', 'tenant'])->prefix('cashier')->group(function (): void {
    Route::get('current', [CashierController::class, 'current']);
    Route::post('current/movements', [CashierController::class, 'addMovement']);
    Route::delete('current/movements/{movementId}', [CashierController::class, 'removeMovement'])->whereNumber('movementId');
    Route::post('sessions', [CashierController::class, 'open']);
});
