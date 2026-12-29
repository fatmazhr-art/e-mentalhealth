<?php

namespace App\Services;

class MoodStatisticService
{
    private const SKOR = ['positif' => 3, 'netral' => 2, 'negatif' => 1];

    public function rataRata(array $kategori): ?float
    {
        if (count($kategori) === 0) {
            return null;
        }

        $skor = array_map(fn (string $k) => self::SKOR[$k], $kategori);

        return round(array_sum($skor) / count($skor), 2);
    }

    public function dataGrafik(array $catatan): array
    {
        $perTanggal = [];
        foreach ($catatan as $item) {
            $perTanggal[$item['tanggal']][] = $item['kategori'];
        }
        ksort($perTanggal);

        $hasil = [];
        foreach ($perTanggal as $tanggal => $daftar) {
            $hasil[] = ['tanggal' => $tanggal, 'rata_rata' => $this->rataRata($daftar)];
        }

        return $hasil;
    }
}
