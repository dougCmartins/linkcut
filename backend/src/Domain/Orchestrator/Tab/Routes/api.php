<?php

declare(strict_types=1);

use Domain\Orchestrator\Tab\Controllers\TabController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:api', 'tenant'])->prefix('sales/tabs')->group(function (): void {
    Route::get('/', [TabController::class, 'index']);
    Route::post('/', [TabController::class, 'store']);
    Route::post('from-booking/{bookingRequestId}', [TabController::class, 'fromBooking'])->whereNumber('bookingRequestId');
    Route::get('{id}', [TabController::class, 'show'])->whereNumber('id');
    Route::delete('{id}', [TabController::class, 'destroy'])->whereNumber('id');
    Route::post('{id}/items', [TabController::class, 'addItem'])->whereNumber('id');
    Route::delete('{id}/items/{itemId}', [TabController::class, 'removeItem'])->whereNumber(['id', 'itemId']);
    Route::patch('{id}/items/{itemId}', [TabController::class, 'changeItem'])->whereNumber(['id', 'itemId']);
    Route::put('{id}/discount', [TabController::class, 'discount'])->whereNumber('id');
    Route::post('{id}/payments', [TabController::class, 'addPayment'])->whereNumber('id');
    Route::delete('{id}/payments/{paymentId}', [TabController::class, 'removePayment'])->whereNumber(['id', 'paymentId']);
    Route::post('{id}/close', [TabController::class, 'close'])->whereNumber('id');
    Route::post('{id}/reopen', [TabController::class, 'reopen'])->whereNumber('id');
});
