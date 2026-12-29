<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hasil_assesmen', function (Blueprint $table) {
            $table->boolean('anonim')->default(false)->after('id_user');
            $table->string('jurusan', 150)->nullable()->after('anonim');
            $table->string('prodi', 150)->nullable()->after('jurusan');
        });

        // Salin jurusan dan prodi dari profil untuk data asesmen lama.
        if (DB::getDriverName() === 'sqlite') {
            DB::statement("
                UPDATE hasil_assesmen SET
                    jurusan = (SELECT p.jurusan FROM pengguna p WHERE p.id_user = hasil_assesmen.id_user),
                    prodi = (SELECT p.prodi FROM pengguna p WHERE p.id_user = hasil_assesmen.id_user),
                    anonim = CASE WHEN id_user IS NULL THEN 1 ELSE 0 END
            ");
        } else {
            DB::statement("
                UPDATE hasil_assesmen ha
                LEFT JOIN pengguna p ON p.id_user = ha.id_user
                SET
                    ha.jurusan = p.jurusan,
                    ha.prodi = p.prodi,
                    ha.anonim = CASE
                        WHEN ha.id_user IS NULL THEN 1
                        ELSE 0
                    END
            ");
        }

        $label = $this->label();

        DB::statement('DROP VIEW IF EXISTS view_hasil_assesmen_ringkas');
        DB::statement("
            CREATE VIEW view_hasil_assesmen_ringkas AS
            SELECT
                ha.id_sesi,
                CASE
                    WHEN ha.anonim = 1 OR ha.id_user IS NULL
                    THEN {$label}
                    ELSE COALESCE(p.nama_anonim, {$label})
                END AS nama_anonim,
                (ha.anonim = 1 OR ha.id_user IS NULL) AS anonim,
                COALESCE(ha.prodi, p.prodi) AS prodi,
                COALESCE(ha.jurusan, p.jurusan) AS jurusan,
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
        DB::statement('DROP VIEW IF EXISTS view_hasil_assesmen_ringkas');

        Schema::table('hasil_assesmen', function (Blueprint $table) {
            $table->dropColumn(['anonim', 'jurusan', 'prodi']);
        });

        // Pulihkan definisi view sebelumnya.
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

    // SQLite lama tidak mengenal CONCAT, jadi pakai operator ||
    private function label(): string
    {
        return DB::getDriverName() === 'sqlite'
            ? "'Anonim ' || ha.id_sesi"
            : "CONCAT('Anonim ', ha.id_sesi)";
    }
};
