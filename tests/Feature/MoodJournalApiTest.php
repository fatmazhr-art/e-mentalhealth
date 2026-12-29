<?php

namespace Tests\Feature;

use App\Models\MoodTracker;
use App\Models\Pengguna;
use App\Models\Perasaan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MoodJournalApiTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $user;
    private Perasaan $perasaan;

    protected function setUp(): void
    {
        parent::setUp();

        // Buat user dengan role 'user' dan login menggunakan Sanctum
        $this->user = Pengguna::create([
            'nama'       => 'Fatma Test',
            'nama_anonim'=> 'AnonFatma',
            'role'       => 'user',
            'email'      => 'fatma.test.' . uniqid() . '@example.com',
            'kata_sandi' => bcrypt('password123'),
        ]);

        // Ambil data perasaan pertama yang ada di DB, atau buat baru jika kosong
        $this->perasaan = Perasaan::first() ?? Perasaan::create([
            'nama'     => 'Senang',
            'kategori' => 'positif',
        ]);

        Sanctum::actingAs($this->user);
    }

    public function test_post_jurnal_berhasil_mengembalikan_201(): void
    {
        $response = $this->postJson('/api/v1/mood', [
            'id_perasaan' => $this->perasaan->id_perasaan,
            'jurnal'      => 'Hari ini sangat produktif dan tenang.',
            'tanggal'     => '2026-12-29',
        ]);

        $response->assertCreated()
                 ->assertJson([
                     'success' => true,
                     'message' => 'Catatan mood berhasil disimpan',
                     'data'    => [
                         'id_perasaan' => $this->perasaan->id_perasaan,
                         'jurnal'      => 'Hari ini sangat produktif dan tenang.',
                         'tanggal'     => '2026-12-29',
                     ],
                 ]);
    }

    public function test_put_jurnal_berhasil_diperbarui(): void
    {
        $mood = MoodTracker::create([
    'id_user'        => $this->user->id_user,
    'id_perasaan'    => $this->perasaan->id_perasaan,
    'journal_cipher' => 'Catatan awal.',
    'tanggal'        => '2026-12-29',
]);

        $response = $this->putJson("/api/v1/mood/{$mood->id_mt}", [
            'jurnal' => 'Catatan setelah diperbarui.',
        ]);

        $response->assertOk()
                 ->assertJson([
                     'success' => true,
                     'message' => 'Catatan mood berhasil diperbarui',
                     'data'    => [
                         'jurnal' => 'Catatan setelah diperbarui.',
                     ],
                 ]);
    }

    public function test_delete_jurnal_berhasil_dihapus(): void
    {
        $mood = MoodTracker::create([
    'id_user'        => $this->user->id_user,
    'id_perasaan'    => $this->perasaan->id_perasaan,
    'journal_cipher' => 'Catatan yang akan dihapus.',
    'tanggal'        => '2026-12-29',
]);

        $response = $this->deleteJson("/api/v1/mood/{$mood->id_mt}");

        $response->assertOk()
                 ->assertJson([
                     'success' => true,
                     'message' => 'Catatan mood berhasil dihapus',
                 ]);
    }

    public function test_post_jurnal_input_tidak_valid_mengembalikan_422(): void
    {
        $response = $this->postJson('/api/v1/mood', [
            'id_perasaan' => 999999, // tidak ada di tabel perasaan
            'tanggal'     => 'bukan-tanggal',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['id_perasaan', 'tanggal']);
    }
}