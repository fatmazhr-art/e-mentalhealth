<?php

namespace Tests\Feature;

use Database\Factories\MoodTrackerFactory;
use Database\Factories\PenggunaFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MoodApiBacaTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_semua_jurnal_milik_sendiri(): void
    {
        $pengguna = PenggunaFactory::new()->create();
        MoodTrackerFactory::new()->count(2)->create(['id_user' => $pengguna->id_user]);
        MoodTrackerFactory::new()->create(); // milik orang lain, tidak boleh ikut
        Sanctum::actingAs($pengguna);

        $response = $this->getJson('/api/v1/mood');

        $response->assertOk();
        $response->assertJsonCount(2, 'data');
    }

    public function test_get_detail_jurnal(): void
    {
        $pengguna = PenggunaFactory::new()->create();
        $mood = MoodTrackerFactory::new()->create(['id_user' => $pengguna->id_user]);
        Sanctum::actingAs($pengguna);

        $response = $this->getJson("/api/v1/mood/{$mood->id_mt}");

        $response->assertStatus(200);
        $this->assertNotNull($response->json('data.jurnal'));
    }

    public function test_jurnal_tidak_ada_404(): void
    {
        Sanctum::actingAs(PenggunaFactory::new()->create());

        $response = $this->getJson('/api/v1/mood/9999');

        $response->assertNotFound();
    }

    public function test_belum_login_401(): void
    {
        $response = $this->getJson('/api/v1/mood');

        $response->assertStatus(401);
    }
}
