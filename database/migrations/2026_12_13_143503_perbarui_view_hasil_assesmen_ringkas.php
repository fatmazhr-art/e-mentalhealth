<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
                // SQLite (testing): view dibuat oleh migration 2026_12_25_182709
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        $label = $this->label();

        DB::statement('DROP VIEW IF EXISTS view_hasil_assesmen_ringkas');
        DB::statement("
            CREATE VIEW view_hasil_assesmen_ringkas AS
            SELECT
                ha.id_sesi,
                COALESCE(p.nama_anonim, {$label}) AS nama_anonim,
                (ha.id_user IS NULL) AS anonim,
                p.prodi,
                p.jurusan,
                ha.kategori_hasil,
                ha.dominan,
                ha.skor_stress,
                ha.skor_depresi,
                ha.skor_cemas,
                ha.kategori_stres,
                ha.kategori_depresi,
                ha.kategori_cemas,
                ha.kategori_penyebab,
                ha.tanggal
            FROM hasil_assesmen ha
            LEFT JOIN pengguna p ON p.id_user = ha.id_user
        ");
    }

    public function down(): void
    {
        // kembali ke definisi view lama
        DB::statement('DROP VIEW IF EXISTS view_hasil_assesmen_ringkas');
        DB::statement("
            CREATE VIEW view_hasil_assesmen_ringkas AS
            SELECT
                ha.id_sesi,
                p.nama_anonim,
                p.prodi,
                ha.kategori_hasil,
                ha.skor_stress,
                ha.skor_depresi,
                ha.skor_cemas,
                ha.tanggal
            FROM hasil_assesmen ha
            JOIN pengguna p ON p.id_user = ha.id_user
        ");
    }

    // SQLite lama tidak mengenal CONCAT, jadi pakai operator ||
    private function label(): string
    {
        return DB::getDriverName() === 'sqlite'
            ? "'Anonim ' || ha.id_sesi"
            : "CONCAT('Anonim ', ha.id_sesi)";
    }
};
