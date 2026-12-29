<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Hapus data ketersediaan lama yang hanya digunakan untuk testing.
        DB::table('ketersediaan_konselor')->delete();

        Schema::table('ketersediaan_konselor', function (Blueprint $table) {
            $table->dropForeign(['id_jadwal']);
            $table->dropUnique(['id_jadwal', 'id_konselor']);
            $table->dropColumn('id_jadwal');

            $table->foreignId('id_template_sesi')
                ->after('id_ketersediaan')
                ->constrained('template_sesi', 'id_template_sesi')
                ->cascadeOnDelete();

            $table->unique(['id_template_sesi', 'id_konselor']);
        });
    }

    public function down(): void
    {
        Schema::table('ketersediaan_konselor', function (Blueprint $table) {
            $table->dropForeign(['id_template_sesi']);
            $table->dropUnique(['id_template_sesi', 'id_konselor']);
            $table->dropColumn('id_template_sesi');

            $table->foreignId('id_jadwal')
                ->constrained('jadwal_sesi', 'id_jadwal')
                ->cascadeOnDelete();

            $table->unique(['id_jadwal', 'id_konselor']);
        });
    }
};
