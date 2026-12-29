<?php

namespace Tests\Unit;

use App\Services\AssesmenScoring;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DassScoringServiceTest extends TestCase
{
    public function test_skor_dan_kategori_semua_jawaban_satu(): void
    {
        $hasil = (new AssesmenScoring())->hitung(array_fill(1, 21, 1));

        // 7 butir x nilai 1 x pengali 2 = 14
        $this->assertEquals(14, $hasil['subskala']['depresi']['skor']);
        $this->assertEquals(14, $hasil['subskala']['cemas']['skor']);
        $this->assertEquals(14, $hasil['subskala']['stres']['skor']);

        $this->assertEquals('sedang', $hasil['subskala']['depresi']['kode']);
        $this->assertEquals('sedang', $hasil['subskala']['cemas']['kode']);
        $this->assertEquals('normal', $hasil['subskala']['stres']['kode']);
    }

    public static function nilaiBatas(): array
    {
        // skala, skor mentah, kategori yang diharapkan
        return [
            'depresi batas normal' => ['depresi', 4, 'normal'],
            'depresi mulai ringan' => ['depresi', 5, 'ringan'],
            'cemas batas sedang'   => ['cemas', 7, 'sedang'],
            'cemas mulai berat'    => ['cemas', 8, 'berat'],
            'stres batas berat'    => ['stres', 16, 'berat'],
            'stres sangat berat'   => ['stres', 17, 'sangat_berat'],
        ];
    }

    #[DataProvider('nilaiBatas')]
    public function test_kategori_di_nilai_batas(string $skala, int $mentah, string $harapan): void
    {
        $jawaban = array_fill(1, 21, 0);
        $sisa = $mentah;
        foreach (config("assesmen.kunci.$skala") as $nomor) {
            $jawaban[$nomor] = min(3, $sisa);
            $sisa -= $jawaban[$nomor];
        }

        $hasil = (new AssesmenScoring())->hitung($jawaban);

        $this->assertEquals($mentah * 2, $hasil['subskala'][$skala]['skor']);
        $this->assertEquals($harapan, $hasil['subskala'][$skala]['kode']);
    }
}