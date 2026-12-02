<?php

namespace App\Services;

use App\Mail\ResetPasswordOtpMail;
use App\Models\Pengguna;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OtpService
{
    private const MAX_ATTEMPTS = 5;
    private const TTL_MINUTES = 15;

    /**
     * Buat OTP 6 digit, simpan hash dan masa berlaku 15 menit, lalu kirim email.
     */
    public function kirim(int $idUser, string $email, string $nama): string
    {
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Pengguna::where('id_user', $idUser)->update([
            'kode_otp'        => Hash::make($otp),
            'otp_kedaluwarsa' => now()->addMinutes(self::TTL_MINUTES),
        ]);

        Cache::forget($this->attemptsCacheKey($idUser));

        try {
            Mail::to($email)->send(new ResetPasswordOtpMail($otp, $nama));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirimkan email OTP reset password: ' . $e->getMessage());
        }

        return $otp;
    }

    /**
     * Verifikasi OTP untuk pengguna tertentu.
     *
     * @return string ok|tidak_ada|kedaluwarsa|salah|terkunci
     */
    public function verifikasi(int $idUser, string $otp): string
    {
        $pengguna = Pengguna::where('id_user', $idUser)
            ->first(['id_user', 'kode_otp', 'otp_kedaluwarsa']);

        if (! $pengguna || ! $pengguna->kode_otp || ! $pengguna->otp_kedaluwarsa) {
            return 'tidak_ada';
        }

        if (now()->greaterThan($pengguna->otp_kedaluwarsa)) {
            return 'kedaluwarsa';
        }

        $cacheKey = $this->attemptsCacheKey($idUser);

        if (! Hash::check($otp, $pengguna->kode_otp)) {
            $attempts = ((int) Cache::get($cacheKey, 0)) + 1;

            if ($attempts >= self::MAX_ATTEMPTS) {
                $this->bersihkan($idUser);
                Cache::forget($cacheKey);

                return 'terkunci';
            }

            Cache::put($cacheKey, $attempts, now()->addMinutes(self::TTL_MINUTES));

            return 'salah';
        }

        Cache::forget($cacheKey);

        return 'ok';
    }

    private function attemptsCacheKey(int $idUser): string
    {
        return "otp_attempts:{$idUser}";
    }

    /**
     * Hapus kode OTP dan masa berlaku setelah dipakai.
     */
    public function bersihkan(int $idUser): void
    {
        Pengguna::where('id_user', $idUser)->update([
            'kode_otp'        => null,
            'otp_kedaluwarsa' => null,
        ]);
    }

    /**
     * Cek apakah aplikasi berjalan dalam mode pengujian OTP.
     */
    public function modePengujian(): bool
    {
        return (bool) config('app.debug') && config('mail.default') === 'log';
    }
}
