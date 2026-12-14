<?php

use App\Http\Controllers\Api\AsesmenController;
use Illuminate\Support\Facades\Route;

/*
| Modul B: Asesmen. Dimuat otomatis oleh routes/api.php dengan prefix /api/v1.
|
| PENGECUALIAN DISENGAJA dari "Definisi Selesai" (semua endpoint auth:sanctum):
| mengambil soal dan mengirim jawaban boleh tanpa login, karena hanya asesmen yang terbuka
| untuk pengguna anonim. Semua fitur lain tetap wajib login. Catat ini di Pull Request.
*/

// Terbuka (tanpa login)
Route::get('/assessments/questions', [AsesmenController::class, 'soal']);
Route::post('/assessments', [AsesmenController::class, 'simpan'])->middleware('throttle:20,1');

// Wajib login. 'history' harus sebelum '{hasil:uuid}' agar tidak dianggap sebagai uuid.
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/assessments/history', [AsesmenController::class, 'riwayat']);
    Route::get('/assessments/{hasil:uuid}', [AsesmenController::class, 'detail']);
});
