<?php

namespace Tests\Feature;

use Database\Factories\PenggunaFactory;
use Database\Factories\SoalFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminPertanyaanAssesmenTest extends TestCase
{
    use RefreshDatabase;

    private function sebagaiAdmin(): static
    {
        $admin = PenggunaFactory::new()->admin()->create();

        return $this->withSession([
            'admin_logged_in' => true,
            'admin_id' => $admin->id_user,
        ]);
    }

    private function dataSoal(): array
    {
        return [
            'jenis' => 'penyebab',
            'pertanyaan' => 'Seberapa berat tugas akhirmu?',
            'tipe_jawaban' => 'skala',
            'tampil_untuk' => ['stres'],
            'kategori_penyebab' => 'Tugas Akhir',
            'label_skala_min' => 'Ringan',
            'label_skala_maks' => 'Berat',
        ];
    }

    private function soalPenyebab()
    {
        return SoalFactory::new()->create([
            'jenis' => 'penyebab',
            'kategori' => null,
            'tipe_jawaban' => 'skala',
        ]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('admin.assesmen.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_melihat_daftar_soal(): void
    {
        $this->soalPenyebab();

        $this->sebagaiAdmin()
            ->get(route('admin.assesmen.index', ['tab' => 'konfigurasi']))
            ->assertOk()
            ->assertViewHas('soalPenyebab', fn ($soal) => count($soal) === 1);
    }

    public function test_admin_menambah_soal_penyebab(): void
    {
        $this->sebagaiAdmin()
            ->postJson(route('admin.assesmen.store'), $this->dataSoal())
            ->assertCreated()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('soal', [
            'pertanyaan' => 'Seberapa berat tugas akhirmu?',
            'kategori_penyebab' => 'tugas_akhir',
        ]);
    }

    public function test_soal_dass_tidak_bisa_ditambah(): void
    {
        $this->sebagaiAdmin()
            ->postJson(route('admin.assesmen.store'), ['jenis' => 'dass'])
            ->assertStatus(422);

        $this->assertDatabaseCount('soal', 0);
    }

    public function test_tambah_soal_gagal_jika_data_kosong(): void
    {
        $this->sebagaiAdmin()
            ->postJson(route('admin.assesmen.store'), ['jenis' => 'penyebab'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['pertanyaan', 'tipe_jawaban', 'tampil_untuk']);
    }

    public function test_admin_mengubah_soal(): void
    {
        $soal = $this->soalPenyebab();

        $this->sebagaiAdmin()
            ->putJson(route('admin.assesmen.update', $soal->id_soal), ['pertanyaan' => 'Pertanyaan baru'])
            ->assertOk();

        $this->assertDatabaseHas('soal', ['id_soal' => $soal->id_soal, 'pertanyaan' => 'Pertanyaan baru']);
    }

    public function test_admin_menghapus_soal_yang_belum_dijawab(): void
    {
        $soal = $this->soalPenyebab();

        $this->sebagaiAdmin()
            ->deleteJson(route('admin.assesmen.destroy', $soal->id_soal))
            ->assertOk();

        $this->assertDatabaseMissing('soal', ['id_soal' => $soal->id_soal]);
    }

    public function test_soal_yang_sudah_dijawab_hanya_dinonaktifkan(): void
    {
        $soal = $this->soalPenyebab();

        // Tunda cek foreign key (SQLite) agar tidak perlu membuat sesi asesmen
        DB::statement('PRAGMA defer_foreign_keys = ON');
        DB::table('detail_penyebab')->insert(['id_sesi' => 999, 'id_soal' => $soal->id_soal]);

        $this->sebagaiAdmin()
            ->deleteJson(route('admin.assesmen.destroy', $soal->id_soal))
            ->assertOk();

        $this->assertDatabaseHas('soal', ['id_soal' => $soal->id_soal, 'aktif' => false]);
    }

    public function test_soal_dass_tidak_bisa_dihapus(): void
    {
        $soal = SoalFactory::new()->create();

        $this->sebagaiAdmin()
            ->deleteJson(route('admin.assesmen.destroy', $soal->id_soal))
            ->assertStatus(422);

        $this->assertDatabaseHas('soal', ['id_soal' => $soal->id_soal]);
    }
}
