<?php

namespace Tests\Unit;

use App\Services\AssesmenScoring;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 */
class AssesmenScoringTest extends TestCase
{
    /** Membuat 21 jawaban dengan skor mentah tertentu per subskala (tiap butir 0..3). */
    private function jawaban(int $depresi = 0, int $cemas = 0, int $stres = 0): array
    {
        $jawaban = array_fill(1, 21, 0);

        foreach (['depresi' => $depresi, 'cemas' => $cemas, 'stres' => $stres] as $sub => $mentah) {
            $sisa = $mentah;
            foreach (config("assesmen.kunci.$sub") as $no) {
                $nilai = min(3, $sisa);
                $jawaban[$no] = $nilai;
                $sisa -= $nilai;
            }
            $this->assertSame(0, $sisa, "Skor mentah $mentah tidak mungkin untuk 7 butir.");
        }

        return $jawaban;
    }

    private function hitung(array $jawaban): array
    {
        return app(AssesmenScoring::class)->hitung($jawaban);
    }

    // ---------------------------------------------------------------- kunci

    public function test_kunci_lengkap_dan_tidak_duplikat(): void
    {
        $semua = [];
        foreach (config('assesmen.kunci') as $butir) {
            $this->assertCount(7, $butir);
            $semua = array_merge($semua, $butir);
        }
        sort($semua);

        $this->assertSame(range(1, 21), $semua);
    }

    // ----------------------------------------------------- 11.1 uji dasar

    public function test_semua_nol_semua_normal(): void
    {
        $hasil = $this->hitung($this->jawaban());

        foreach ($hasil['subskala'] as $h) {
            $this->assertSame(0, $h['skor']);
            $this->assertSame('normal', $h['kode']);
        }
        $this->assertSame([], $hasil['dominan']);
        $this->assertSame('normal', $hasil['kategori_hasil']);
        $this->assertFalse($hasil['perlu_konseling']);
    }

    public function test_semua_tiga_semua_sangat_berat(): void
    {
        $hasil = $this->hitung(array_fill(1, 21, 3));

        foreach ($hasil['subskala'] as $h) {
            $this->assertSame(21, $h['mentah']);
            $this->assertSame(42, $h['skor']);
            $this->assertSame('sangat_berat', $h['kode']);
        }
    }

    public function test_contoh_hitungan_stres_22_sedang(): void
    {
        // butir stres 1,6,8,11,12,14,18 = 2,1,3,2,1,1,1
        $jawaban = array_fill(1, 21, 0);
        foreach ([1 => 2, 6 => 1, 8 => 3, 11 => 2, 12 => 1, 14 => 1, 18 => 1] as $no => $nilai) {
            $jawaban[$no] = $nilai;
        }

        $stres = $this->hitung($jawaban)['subskala']['stres'];

        $this->assertSame(11, $stres['mentah']);
        $this->assertSame(22, $stres['skor']);
        $this->assertSame('sedang', $stres['kode']);
    }

    // ---------------------------------------------------- 11.2 uji batas

    public static function batasKategori(): array
    {
        return [
            'depresi 4'  => ['depresi', 4, 8, 'normal'],
            'depresi 5'  => ['depresi', 5, 10, 'ringan'],
            'depresi 6'  => ['depresi', 6, 12, 'ringan'],
            'depresi 7'  => ['depresi', 7, 14, 'sedang'],
            'depresi 10' => ['depresi', 10, 20, 'sedang'],
            'depresi 11' => ['depresi', 11, 22, 'berat'],
            'depresi 13' => ['depresi', 13, 26, 'berat'],
            'depresi 14' => ['depresi', 14, 28, 'sangat_berat'],

            'cemas 3'  => ['cemas', 3, 6, 'normal'],
            'cemas 4'  => ['cemas', 4, 8, 'ringan'],
            'cemas 5'  => ['cemas', 5, 10, 'sedang'],
            'cemas 7'  => ['cemas', 7, 14, 'sedang'],
            'cemas 8'  => ['cemas', 8, 16, 'berat'],
            'cemas 9'  => ['cemas', 9, 18, 'berat'],
            'cemas 10' => ['cemas', 10, 20, 'sangat_berat'],

            'stres 7'  => ['stres', 7, 14, 'normal'],
            'stres 8'  => ['stres', 8, 16, 'ringan'],
            'stres 9'  => ['stres', 9, 18, 'ringan'],
            'stres 10' => ['stres', 10, 20, 'sedang'],
            'stres 12' => ['stres', 12, 24, 'sedang'],
            'stres 13' => ['stres', 13, 26, 'berat'],
            'stres 16' => ['stres', 16, 32, 'berat'],
            'stres 17' => ['stres', 17, 34, 'sangat_berat'],
        ];
    }

    #[DataProvider('batasKategori')]
    public function test_batas_kategori(string $sub, int $mentah, int $skor, string $kode): void
    {
        $hasil = $this->hitung($this->jawaban(...[$sub => $mentah]));

        $this->assertSame($skor, $hasil['subskala'][$sub]['skor']);
        $this->assertSame($kode, $hasil['subskala'][$sub]['kode']);
    }

    // ---------------------------------------------- 11.3 subskala dominan

    public static function kasusDominan(): array
    {
        // [mentah depresi, mentah cemas, mentah stres, dominan yang diharapkan]
        return [
            'semua nol'                      => [0, 0, 0, []],
            'semua normal walau stres 14'    => [4, 3, 7, []],
            'hanya stres non-normal'         => [4, 3, 11, ['stres']],
            'kategori menang atas skor sama' => [10, 10, 0, ['cemas']],
            'kategori sama, skor lebih besar' => [7, 0, 10, ['stres']],
            'seri depresi dan cemas'         => [7, 7, 0, ['depresi', 'cemas']],
            'kategori menang atas skor'      => [5, 3, 7, ['depresi']],
            'seri tiga'                      => [21, 21, 21, ['depresi', 'cemas', 'stres']],
        ];
    }

    #[DataProvider('kasusDominan')]
    public function test_subskala_dominan(int $d, int $a, int $s, array $diharapkan): void
    {
        $hasil = $this->hitung($this->jawaban($d, $a, $s));

        $this->assertSame($diharapkan, $hasil['dominan']);
    }

    // ------------------------------------------- 11.6 rekomendasi konseling

    public static function kasusKonseling(): array
    {
        // [mentah depresi, mentah cemas, mentah stres, perlu_konseling]
        return [
            'semua normal'                    => [0, 0, 0, false],
            'dominan ringan (depresi 10)'     => [5, 0, 0, false],
            'stres 24 sedang'                 => [0, 0, 12, false],
            'stres 26 berat'                  => [0, 0, 13, true],
            'depresi 20 sedang'               => [10, 0, 0, false],
            'depresi 22 berat'                => [11, 0, 0, true],
            'depresi 28 sangat berat'         => [14, 0, 0, true],
            'cemas sedang, depresi berat'     => [11, 5, 0, true],
        ];
    }

    #[DataProvider('kasusKonseling')]
    public function test_perlu_konseling(int $d, int $a, int $s, bool $diharapkan): void
    {
        $hasil = $this->hitung($this->jawaban($d, $a, $s));

        $this->assertSame($diharapkan, $hasil['perlu_konseling']);
    }

    // ------------------------------------------------ 11.5 uji penolakan

    public function test_menolak_jawaban_kurang_dari_21(): void
    {
        $jawaban = $this->jawaban();
        unset($jawaban[21]);

        $this->expectException(InvalidArgumentException::class);
        $this->hitung($jawaban);
    }

    public function test_menolak_nomor_butir_yang_tidak_lengkap(): void
    {
        $jawaban = $this->jawaban();
        unset($jawaban[21]);
        $jawaban[22] = 0; // tetap 21 elemen, tapi butir 21 hilang

        $this->expectException(InvalidArgumentException::class);
        $this->hitung($jawaban);
    }

    public static function nilaiTidakValid(): array
    {
        return [
            'empat'   => [4],
            'minus'   => [-1],
            'desimal' => [1.5],
            'null'    => [null],
        ];
    }

    #[DataProvider('nilaiTidakValid')]
    public function test_menolak_nilai_tidak_valid(mixed $nilai): void
    {
        $jawaban = $this->jawaban();
        $jawaban[5] = $nilai;

        $this->expectException(InvalidArgumentException::class);
        $this->hitung($jawaban);
    }
}
