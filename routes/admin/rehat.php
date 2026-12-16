<?php

use App\Http\Controllers\Admin\AdminRehatController;
use Illuminate\Support\Facades\Route;

// Modul C: konten rehat
Route::middleware('admin.auth')->group(function () {
    Route::get('/rehat', [AdminRehatController::class, 'index'])->name('admin.rehat.index');
    Route::post('/rehat', [AdminRehatController::class, 'store'])->name('admin.rehat.store');
    Route::put('/rehat/{id}', [AdminRehatController::class, 'update'])->whereNumber('id')->name('admin.rehat.update');
    Route::patch('/rehat/{id}/terbitkan', [AdminRehatController::class, 'terbitkan'])->whereNumber('id')->name('admin.rehat.terbitkan');
    Route::delete('/rehat/{id}', [AdminRehatController::class, 'destroy'])->whereNumber('id')->name('admin.rehat.destroy');
});
