<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sesi_konsultasi', function (Blueprint $table) {
            // Jadwal lama tetap dipertahankan untuk riwayat booking.
            $table->unsignedBigInteger('id_jadwal')->nullable()->change();

            // Kolom untuk sistem booking baru.
            $table->date('tanggal')->nullable()->after('id_jadwal');

            $table->foreignId('id_template_sesi')
                ->nullable()
                ->after('tanggal')
                ->constrained('template_sesi', 'id_template_sesi')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sesi_konsultasi', function (Blueprint $table) {
            $table->dropForeign(['id_template_sesi']);
            $table->dropColumn(['tanggal', 'id_template_sesi']);

            $table->unsignedBigInteger('id_jadwal')->nullable(false)->change();
        });
    }
};
