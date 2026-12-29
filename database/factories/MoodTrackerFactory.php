<?php

namespace Database\Factories;

use App\Models\MoodTracker;
use Illuminate\Database\Eloquent\Factories\Factory;

class MoodTrackerFactory extends Factory
{
    protected $model = MoodTracker::class;

    public function definition(): array
    {
        return [
            'id_user' => PenggunaFactory::new(),
            'id_perasaan' => PerasaanFactory::new(),
            'journal_cipher' => fake()->sentence(),
            'tanggal' => now()->toDateString(),
        ];
    }
}
