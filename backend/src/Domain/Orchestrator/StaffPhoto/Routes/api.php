<?php

declare(strict_types=1);

use Domain\Orchestrator\StaffPhoto\Controllers\StaffPhotoController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:api', 'tenant'])->group(function (): void {
    Route::put('team/staff/{id}/photo', [StaffPhotoController::class, 'update'])->whereNumber('id');
});
