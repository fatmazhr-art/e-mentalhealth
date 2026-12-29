<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('forum_diskusi_anonim', function (Blueprint $table) {
                $table->json('kategori')->change();
            });
            DB::statement('UPDATE forum_diskusi_anonim SET kategori = json_array(kategori)');

            return;
        }

        DB::statement('ALTER TABLE forum_diskusi_anonim ADD kategori_baru JSON NULL');
        DB::statement('UPDATE forum_diskusi_anonim SET kategori_baru = JSON_ARRAY(kategori)');
        DB::statement('ALTER TABLE forum_diskusi_anonim DROP COLUMN kategori, CHANGE kategori_baru kategori JSON NOT NULL');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement("UPDATE forum_diskusi_anonim SET kategori = json_extract(kategori, '$[0]')");
            Schema::table('forum_diskusi_anonim', function (Blueprint $table) {
                $table->string('kategori', 50)->change();
            });

            return;
        }

        DB::statement('ALTER TABLE forum_diskusi_anonim ADD kategori_lama VARCHAR(50) NULL');
        DB::statement("UPDATE forum_diskusi_anonim SET kategori_lama = JSON_UNQUOTE(JSON_EXTRACT(kategori, '$[0]'))");
        DB::statement('ALTER TABLE forum_diskusi_anonim DROP COLUMN kategori, CHANGE kategori_lama kategori VARCHAR(50) NOT NULL');
    }
};
