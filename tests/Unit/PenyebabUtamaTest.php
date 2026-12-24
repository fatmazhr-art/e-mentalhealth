<?php

namespace Tests\Unit;

use App\Services\PenyebabUtama;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Kasus uji aturan penyebab utama (docs/DASS-21_Panduan_Skoring.md bagian 9 dan 11.4).
 * Memakai Tests\TestCase agar config('assesmen.urutan_penyebab') tersedia.
 * Jalankan: php artisan test --filter=PenyebabUtamaTest
 */
class PenyebabUtamaTest extends TestCase
{
    public static function kasus(): array
    {
        // [rata-rata per kategori, pilihan langsung, kode yang diharapkan, apakah seri]
        return [
            'rata-rata tertinggi menang' => [
                ['tugas_akhir' => 4.5, 'magang' => 2.0, 'lainnya' => 2.5], null, 'tugas_akhir', false,
            ],
            'pilihan langsung diabaikan jika tidak seri' => [
                ['tugas_akhir' => 4.5, 'magang' => 2.0, 'lainnya' => 2.5], 'lainnya', 'tugas_akhir', false,
            ],
            'seri dipecah pilihan langsung' => [
                ['tugas_akhir' => 3.0, 'magang' => 3.0, 'lainnya' => 2.0], 'magang', 'magang', true,
            ],
            'seri, pilihan langsung bukan yang seri, pakai urutan tetap' => [
                ['tugas_akhir' => 3.0, 'magang' => 3.0, 'lainnya' => 2.0], 'lainnya', 'tugas_akhir', true,
            ],
            'seri tanpa pilihan langsung, urutan tetap' => [
                ['tugas_akhir' => 3.0, 'magang' => 3.0, 'lainnya' => 2.0], null, 'tugas_akhir', true,
            ],
            'seri magang dan lainnya, urutan tetap' => [
                ['tugas_akhir' => 1.0, 'magang' => 3.5, 'lainnya' => 3.5], null, 'magang', true,
            ],
            'seri tiga kategori' => [
                ['tugas_akhir' => 1.0, 'magang' => 1.0, 'lainnya' => 1.0], null, 'tugas_akhir', true,
            ],
            'kategori buatan admin menyusul setelah urutan tetap' => [
                ['akademik' => 4.0, 'lainnya' => 4.0], null, 'lainnya', true,
            ],
            'dua kategori buatan admin seri, menurut abjad' => [
                ['keuangan' => 4.0, 'akademik' => 4.0], null, 'akademik', true,
            ],
            'desimal yang sama dianggap seri' => [
                ['tugas_akhir' => 7 / 3, 'magang' => 14 / 6], null, 'tugas_akhir', true,
            ],
            'tanpa soal skala, pakai pilihan langsung' => [
                [], 'magang', 'magang', false,
            ],
            'tanpa soal skala dan tanpa pilihan langsung' => [
                [], null, null, false,
            ],
        ];
    }

    #[DataProvider('kasus')]
    public function test_menentukan_penyebab_utama(array $rata, ?string $langsung, ?string $kode, bool $seri): void
    {
        $hasil = (new PenyebabUtama())->tentukan($rata, $langsung);

        $this->assertSame($kode, $hasil['kode']);
        $this->assertSame($seri, $hasil['seri']);
    }
}
