<?php

namespace Database\Seeders;

use App\Models\Perasaan;
use Illuminate\Database\Seeder;

class PerasaanSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            ['Luar Biasa',  'positif'],
            ['Gembira',     'positif'],
            ['Biasa saja',  'netral'],
            ['Sedih',       'negatif'],
            ['Sangat sedih','negatif'],
            ['Cemas',       'negatif'],
        ];

        foreach ($daftar as [$nama, $kategori]) {
            Perasaan::create([
                'nama' => $nama,
                'kategori' => $kategori,
            ]);
        }
    }
}
