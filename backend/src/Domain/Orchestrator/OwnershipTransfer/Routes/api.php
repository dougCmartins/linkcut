<?php

declare(strict_types=1);

use Domain\Orchestrator\OwnershipTransfer\Controllers\OwnershipTransferController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:api', 'tenant'])->group(function (): void {
    Route::get('organization/ownership-transfer', [OwnershipTransferController::class, 'show']);
    Route::post('organization/ownership-transfer', [OwnershipTransferController::class, 'store']);
    Route::post('organization/ownership-transfer/cancel', [OwnershipTransferController::class, 'cancel']);
});
