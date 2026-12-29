<?php

namespace Tests\Feature;

use Database\Factories\MoodTrackerFactory;
use Database\Factories\SoalFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_factory_bisa_membuat_data(): void
    {
        MoodTrackerFactory::new()->create();
        SoalFactory::new()->create();

        $this->assertDatabaseCount('moodtracker', 1);
        $this->assertDatabaseCount('soal', 1);
        $this->assertDatabaseCount('pengguna', 2);
    }
}
