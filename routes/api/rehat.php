<?php

use App\Http\Controllers\Api\RehatController;
use Illuminate\Support\Facades\Route;

// Modul C: Konten Rehat (Mobile)
Route::get('/rehat', [RehatController::class, 'index']);
Route::get('/rehat/kategori', [RehatController::class, 'kategori']);
Route::get('/rehat/{id}', [RehatController::class, 'show'])->whereNumber('id');
