<?php

namespace App\Services;

use App\Models\Pengguna;

class NamaAnonimService
{
    private const KATA_PERTAMA = [
        'Langit', 'Embun', 'Ombak', 'Bulan', 'Angin',
        'Daun', 'Bintang', 'Pelangi', 'Awan', 'Mentari',
        'Senja', 'Cahaya', 'Rintik', 'Bunga', 'Pucuk',
        'Samudra', 'Hujan', 'Riak', 'Lembayung', 'Kupu',
    ];

    private const KATA_KEDUA = [
        'Senja', 'Pagi', 'Tenang', 'Sabit', 'Sepoi',
        'Jatuh', 'Kecil', 'Sore', 'Putih', 'Hangat',
        'Damai', 'Teduh', 'Lembut', 'Cerita', 'Harap',
        'Biru', 'Malam', 'Jernih', 'Rindu', 'Sejuk',
    ];

    /**
     * Hasilkan nama anonim unik dari 2 kata acak untuk tabel pengguna.
     */
    public function generate(): string
    {
        for ($i = 0; $i < 30; $i++) {
            $kandidat = self::KATA_PERTAMA[array_rand(self::KATA_PERTAMA)]
                . ' '
                . self::KATA_KEDUA[array_rand(self::KATA_KEDUA)];

            if (! Pengguna::where('nama_anonim', $kandidat)->exists()) {
                return $kandidat;
            }
        }

        // Fallback jika kombinasi 2 kata sedang penuh
        do {
            $kandidat = self::KATA_PERTAMA[array_rand(self::KATA_PERTAMA)]
                . ' '
                . self::KATA_KEDUA[array_rand(self::KATA_KEDUA)]
                . ' '
                . random_int(10, 9999);
        } while (Pengguna::where('nama_anonim', $kandidat)->exists());

        return $kandidat;
    }
}
