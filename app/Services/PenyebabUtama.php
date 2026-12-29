<?php

namespace App\Services;

/**
 * Menentukan semua kategori penyebab dengan rata-rata skala tertinggi.
 *
 * Jika beberapa kategori memiliki rata-rata tertinggi yang sama,
 * seluruh kategori tersebut dikembalikan.
 */
class PenyebabUtama
{
    /**
     * @param array<string,float> $rata kode kategori => rata-rata nilai skala
     * @param string|null $pilihanLangsung dipertahankan untuk kompatibilitas pemanggil,
     *                                     tetapi tidak digunakan untuk menentukan hasil.
     * @return array{kode: array<int,string>, seri: bool}
     */
    public function tentukan(array $rata, ?string $pilihanLangsung = null): array
    {
        if ($rata === []) {
            return ['kode' => [], 'seri' => false];
        }

        $maks = max($rata);

        $kandidat = array_keys(array_filter(
            $rata,
            fn ($nilai) => abs($nilai - $maks) < 1e-9
        ));

        sort($kandidat, SORT_STRING);

        return [
            'kode' => $kandidat,
            'seri' => count($kandidat) > 1,
        ];
    }
}
