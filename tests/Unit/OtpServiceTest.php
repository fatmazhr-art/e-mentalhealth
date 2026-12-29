<?php

namespace Tests\Unit;

use App\Services\OtpService;
use Database\Factories\PenggunaFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OtpServiceTest extends TestCase
{
    use RefreshDatabase;

    protected OtpService $otpService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->otpService = new OtpService();
        Cache::flush();
    }

    public function test_otp_benar(): void
    {
        $pengguna = PenggunaFactory::new()->create([
            'kode_otp'        => Hash::make('123456'),
            'otp_kedaluwarsa' => now()->addMinutes(15),
        ]);

        $hasil = $this->otpService->verifikasi($pengguna->id_user, '123456');

        $this->assertTrue($hasil === 'ok');
    }

    public function test_otp_salah(): void
    {
        $pengguna = PenggunaFactory::new()->create([
            'kode_otp'        => Hash::make('123456'),
            'otp_kedaluwarsa' => now()->addMinutes(15),
        ]);

        $hasil = $this->otpService->verifikasi($pengguna->id_user, '654321');

        $this->assertFalse($hasil === 'ok');
        $this->assertTrue($hasil === 'salah');
    }

    public function test_otp_kedaluwarsa(): void
    {
        $pengguna = PenggunaFactory::new()->create([
            'kode_otp'        => Hash::make('123456'),
            'otp_kedaluwarsa' => now()->subMinute(),
        ]);

        $hasil = $this->otpService->verifikasi($pengguna->id_user, '123456');

        $this->assertFalse($hasil === 'ok');
        $this->assertTrue($hasil === 'kedaluwarsa');
    }
}