<?php

use App\Http\Controllers\Api\ConsultationController;
use App\Http\Controllers\Api\ScheduleController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/schedules', [ScheduleController::class, 'index']);

    Route::get('/consultations', [ConsultationController::class, 'index']);
});

Route::middleware(['auth:sanctum', 'role:user'])->group(function () {
    Route::post('/consultations', [ConsultationController::class, 'store'])
        ->middleware('throttle:10,1');

    Route::patch('/consultations/{id}/cancel', [ConsultationController::class, 'cancel'])
        ->whereNumber('id');
});
