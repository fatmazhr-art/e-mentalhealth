<?php

use App\Http\Controllers\Api\ChatbotController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/chatbot/history', [ChatbotController::class, 'history']);
    Route::post('/chatbot/messages', [ChatbotController::class, 'sendMessage']);
});