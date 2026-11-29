<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ChatbotController;

// Dikeluarkan dari middleware sementara agar bisa dibuka di browser
Route::get('/chatbot/history', [ChatbotController::class, 'getHistory']);

Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/chatbot/messages', [ChatbotController::class, 'sendMessage']);
});