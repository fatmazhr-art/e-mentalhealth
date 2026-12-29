<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

// Endpoint auth standar (/api/register, /api/login, /api/logout, /api/me)
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
});

/*
| Route API dibagi per modul: setiap file di routes/api/*.php dimuat otomatis
| dengan prefix /api/v1. Tambahkan route modulmu di file miliknya sendiri,
| jangan di file ini. Tiap file mengatur sendiri middleware auth:sanctum / role.
*/
Route::prefix('v1')->group(function () {
    foreach (glob(__DIR__ . '/api/*.php') as $file) {
        require $file;
    }
});

