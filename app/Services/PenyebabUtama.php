<?php

namespace App\Services;

/**
 * Aturan menentukan "penyebab utama" (hal yang paling dirasakan membebani).
 * Fungsi murni tanpa database, supaya mudah diuji (tests/Unit/PenyebabUtamaTest.php).
 *
 * Aturan (disepakati tim):
 * 1. Kategori dengan rata-rata nilai skala tertinggi.
 * 2. Jika seri: pakai kategori yang dipilih mahasiswa pada soal pilihan ganda "paling membebani",
 *    asalkan kategori itu termasuk yang seri.
 * 3. Jika masih seri: urutan tetap di config('assesmen.urutan_penyebab')
 *    (tugas_akhir, magang, lainnya; kategori lain menyusul menurut abjad).
 */
class PenyebabUtama
{
    /**
     * @param array<string,float> $rata            kode kategori => rata-rata nilai skala (1..5)
     * @param string|null         $pilihanLangsung kode opsi yang dipilih pada soal "paling membebani"
     * @return array{kode: string|null, seri: bool}
     */
    public function tentukan(array $rata, ?string $pilihanLangsung): array
    {
        if ($rata === []) {
            // tidak ada soal skala yang bisa dirata-rata: andalkan pilihan langsung
            return ['kode' => $pilihanLangsung, 'seri' => false];
        }

        $maks     = max($rata);
        $kandidat = array_keys(array_filter($rata, fn ($r) => abs($r - $maks) < 1e-9)); // toleransi desimal

        if (count($kandidat) === 1) {
            return ['kode' => $kandidat[0], 'seri' => false];
        }

        // seri: pilihan langsung mahasiswa menang jika ia salah satu dari yang seri
        if ($pilihanLangsung !== null && in_array($pilihanLangsung, $kandidat, true)) {
            return ['kode' => $pilihanLangsung, 'seri' => true];
        }

        // masih seri: urutan tetap, kategori di luar daftar menyusul menurut abjad
        $urutan = config('assesmen.urutan_penyebab', []);
        usort($kandidat, function ($a, $b) use ($urutan) {
            $ia = array_search($a, $urutan, true);
            $ib = array_search($b, $urutan, true);
            $ia = $ia === false ? PHP_INT_MAX : $ia;
            $ib = $ib === false ? PHP_INT_MAX : $ib;

            return ($ia <=> $ib) ?: strcmp($a, $b);
        });

        return ['kode' => $kandidat[0], 'seri' => true];
    }
}
