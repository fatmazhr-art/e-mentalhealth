<?php

namespace App\Services;

/**
 * Perhitungan Certainty Factor (CF) untuk gejala dengan bukti positif (nilai 0 sampai 1).
 *   CF gejala   = CF pakar x CF user
 *   CF gabungan = CF lama + CF baru x (1 - CF lama)
 */
class CertaintyFactorService
{
    /**
     * @param array<int,array{pakar:float,user:float}> $gejala
     * @return float|null null jika tidak ada gejala
     */
    public function hitung(array $gejala): ?float
    {
        $gabungan = null;

        foreach ($gejala as $item) {
            $cf = $item['pakar'] * $item['user'];
            $gabungan = $gabungan === null ? $cf : $gabungan + $cf * (1 - $gabungan);
        }

        return $gabungan;
    }
}
