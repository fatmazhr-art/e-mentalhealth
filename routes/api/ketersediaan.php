<?php

use App\Http\Controllers\Api\CounselorAvailabilityController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:konselor'])->prefix('counselor')->group(function () {
    Route::get('/availability', [CounselorAvailabilityController::class, 'index']);
    Route::patch('/availability/{idJadwal}', [CounselorAvailabilityController::class, 'update'])->whereNumber('idJadwal');
});
