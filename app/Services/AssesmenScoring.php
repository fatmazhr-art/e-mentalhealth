<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Perhitungan skor DASS-21. Satu-satunya tempat rumus (dipakai API dan dashboard admin).
 * Aturan lengkap: docs/DASS-21_Panduan_Skoring.md
 */
class AssesmenScoring
{
    /**
     * @param array<int,int> $jawaban nomor butir (1..21) => nilai (0..3)
     * @return array{
     *   subskala: array<string,array{mentah:int,skor:int,idx_kategori:int,kategori:string,kode:string}>,
     *   dominan: string[],
     *   kategori_hasil: string,
     *   perlu_konseling: bool
     * }
     */
    public function hitung(array $jawaban): array
    {
        $this->validasi($jawaban);

        $hasil = [];
        foreach (config('assesmen.kunci') as $sub => $butir) {
            $mentah = 0;
            foreach ($butir as $no) {
                $mentah += $jawaban[$no];
            }
            $skor = $mentah * config('assesmen.pengali'); // WAJIB dikali 2

            $batas = config("assesmen.batas.$sub");
            $idx = count($batas);                          // default: Sangat berat
            foreach ($batas as $i => $b) {
                if ($skor <= $b) {
                    $idx = $i;
                    break;
                }
            }

            $hasil[$sub] = [
                'mentah'       => $mentah,
                'skor'         => $skor,
                'idx_kategori' => $idx,
                'kategori'     => config('assesmen.label')[$idx],
                'kode'         => config('assesmen.kode_kategori')[$idx],
            ];
        }

        $dominan = $this->dominan($hasil);
        // subskala yang seri pasti sama kategorinya, jadi cukup lihat yang pertama
        $idxDominan = $dominan ? $hasil[$dominan[0]]['idx_kategori'] : 0;

        return [
            'subskala'        => $hasil,
            'dominan'         => $dominan,
            'kategori_hasil'  => config('assesmen.kode_kategori')[$idxDominan],
            'perlu_konseling' => $idxDominan >= config('assesmen.ambang_konseling'),
        ]; // tidak ada skor total
    }

    /**
     * Subskala dominan: abaikan Normal, ambil kategori tertinggi, lalu skor tertinggi.
     * Seri = semua yang seri. Semua Normal = [].
     */
    private function dominan(array $hasil): array
    {
        $kandidat = array_filter($hasil, fn ($h) => $h['idx_kategori'] > 0);
        if (!$kandidat) {
            return [];
        }

        // skor akhir maksimal 42, jadi idx*100 + skor aman dibandingkan
        $nilai = fn ($h) => $h['idx_kategori'] * 100 + $h['skor'];
        $maks = max(array_map($nilai, $kandidat));

        return array_keys(array_filter($kandidat, fn ($h) => $nilai($h) === $maks));
    }

    private function validasi(array $jawaban): void
    {
        if (count($jawaban) !== 21) {
            throw new InvalidArgumentException('Harus ada 21 jawaban.');
        }
        for ($no = 1; $no <= 21; $no++) {
            if (!array_key_exists($no, $jawaban) || !in_array($jawaban[$no], [0, 1, 2, 3], true)) {
                throw new InvalidArgumentException("Jawaban butir $no tidak valid.");
            }
        }
    }
}
