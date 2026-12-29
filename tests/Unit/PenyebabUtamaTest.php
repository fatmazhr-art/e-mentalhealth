<?php

namespace Tests\Unit;

use App\Services\PenyebabUtama;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PenyebabUtamaTest extends TestCase
{
    public static function kasus(): array
    {
        // [rata-rata per kategori, pilihan langsung, semua kode yang diharapkan, apakah seri]
        return [
            'rata-rata tertinggi menang' => [
                ['tugas_akhir' => 4.5, 'magang' => 2.0, 'lainnya' => 2.5],
                null,
                ['tugas_akhir'],
                false,
            ],
            'pilihan langsung tidak mengubah hasil' => [
                ['tugas_akhir' => 4.5, 'magang' => 2.0, 'lainnya' => 2.5],
                'lainnya',
                ['tugas_akhir'],
                false,
            ],
            'dua kategori seri' => [
                ['tugas_akhir' => 3.0, 'magang' => 3.0, 'lainnya' => 2.0],
                'magang',
                ['magang', 'tugas_akhir'],
                true,
            ],
            'pilihan langsung bukan kategori seri' => [
                ['tugas_akhir' => 3.0, 'magang' => 3.0, 'lainnya' => 2.0],
                'lainnya',
                ['magang', 'tugas_akhir'],
                true,
            ],
            'seri magang dan lainnya' => [
                ['tugas_akhir' => 1.0, 'magang' => 3.5, 'lainnya' => 3.5],
                null,
                ['lainnya', 'magang'],
                true,
            ],
            'tiga kategori seri' => [
                ['tugas_akhir' => 1.0, 'magang' => 1.0, 'lainnya' => 1.0],
                null,
                ['lainnya', 'magang', 'tugas_akhir'],
                true,
            ],
            'kategori buatan admin ikut disimpan jika seri' => [
                ['akademik' => 4.0, 'lainnya' => 4.0],
                null,
                ['akademik', 'lainnya'],
                true,
            ],
            'dua kategori buatan admin seri' => [
                ['keuangan' => 4.0, 'akademik' => 4.0],
                null,
                ['akademik', 'keuangan'],
                true,
            ],
            'desimal yang sama dianggap seri' => [
                ['tugas_akhir' => 7 / 3, 'magang' => 14 / 6],
                null,
                ['magang', 'tugas_akhir'],
                true,
            ],
            'tanpa soal skala tidak menghasilkan kategori utama' => [
                [],
                'magang',
                [],
                false,
            ],
        ];
    }

    #[DataProvider('kasus')]
    public function test_menentukan_semua_penyebab_utama(
        array $rata,
        ?string $langsung,
        array $kode,
        bool $seri
    ): void {
        $hasil = (new PenyebabUtama())->tentukan($rata, $langsung);

        $this->assertSame($kode, $hasil['kode']);
        $this->assertSame($seri, $hasil['seri']);
    }
}
