<?php

use App\Http\Controllers\Admin\AdminKonsultasiController;
use Illuminate\Support\Facades\Route;

// Modul D: pantau sesi konsultasi
Route::middleware('admin.auth')->group(function () {
    Route::get('/konsultasi', [AdminKonsultasiController::class, 'index'])->name('admin.konsultasi.index');
    Route::patch('/konsultasi/{id}', [AdminKonsultasiController::class, 'update'])->whereNumber('id')->name('admin.konsultasi.update');
});
