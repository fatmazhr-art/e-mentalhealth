<?php

namespace Database\Factories;

use App\Models\Soal;
use Illuminate\Database\Eloquent\Factories\Factory;

class SoalFactory extends Factory
{
    protected $model = Soal::class;

    public function definition(): array
    {
        return [
            'id_user' => PenggunaFactory::new()->admin(),
            'jenis' => 'dass',
            'pertanyaan' => fake()->sentence(),
            'kategori' => fake()->randomElement(['stres', 'depresi', 'cemas']),
            'bobot' => 1,
        ];
    }
}
