<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ChatbotController;

Route::get('/chatbot/history', [ChatbotController::class, 'history']);
Route::post('/chatbot/messages', [ChatbotController::class, 'send']);