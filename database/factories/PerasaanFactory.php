<?php

namespace Database\Factories;

use App\Models\Perasaan;
use Illuminate\Database\Eloquent\Factories\Factory;

class PerasaanFactory extends Factory
{
    protected $model = Perasaan::class;

    public function definition(): array
    {
        return [
            'nama' => 'Senang',
            'kategori' => 'positif',
        ];
    }
}
