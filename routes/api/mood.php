<?php

use App\Http\Controllers\Api\MoodController;
use Illuminate\Support\Facades\Route;

// Modul C: Mood Tracker & Master Perasaan (Mobile)
Route::middleware(['auth:sanctum', 'role:user'])->group(function () {
    Route::get('/perasaan', [MoodController::class, 'perasaan']);
    Route::get('/mood', [MoodController::class, 'index']);
    Route::post('/mood', [MoodController::class, 'store']);
    Route::get('/mood/{id}', [MoodController::class, 'show'])->whereNumber('id');
    Route::put('/mood/{id}', [MoodController::class, 'update'])->whereNumber('id');
    Route::delete('/mood/{id}', [MoodController::class, 'destroy'])->whereNumber('id');
});
