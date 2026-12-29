<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Membuat kolom JSON sementara.
        DB::statement("
            ALTER TABLE forum_diskusi_anonim
            ADD kategori_baru JSON NULL
        ");

        // Mengubah kategori lama menjadi array JSON.
        DB::statement("
            UPDATE forum_diskusi_anonim
            SET kategori_baru = JSON_ARRAY(kategori)
        ");

        // Mengganti kolom lama dengan kolom JSON.
        DB::statement("
            ALTER TABLE forum_diskusi_anonim
            DROP COLUMN kategori,
            CHANGE kategori_baru kategori JSON NOT NULL
        ");
    }

    public function down(): void
    {
        // Membuat kolom string sementara.
        DB::statement("
            ALTER TABLE forum_diskusi_anonim
            ADD kategori_lama VARCHAR(50) NULL
        ");

        // Mengambil kategori pertama dari array JSON.
        DB::statement("
            UPDATE forum_diskusi_anonim
            SET kategori_lama = JSON_UNQUOTE(
                JSON_EXTRACT(kategori, '$[0]')
            )
        ");

        // Mengembalikan kolom ke VARCHAR.
        DB::statement("
            ALTER TABLE forum_diskusi_anonim
            DROP COLUMN kategori,
            CHANGE kategori_lama kategori VARCHAR(50) NOT NULL
        ");
    }
};
