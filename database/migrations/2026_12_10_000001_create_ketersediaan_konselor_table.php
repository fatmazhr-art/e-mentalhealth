<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ketersediaan_konselor', function (Blueprint $table) {
            $table->id('id_ketersediaan');
            $table->foreignId('id_jadwal')->constrained('jadwal_sesi', 'id_jadwal')->cascadeOnDelete();
            $table->foreignId('id_konselor')->constrained('pengguna', 'id_user')->cascadeOnDelete();
            $table->boolean('aktif')->default(true);
            $table->unique(['id_jadwal', 'id_konselor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ketersediaan_konselor');
    }
};
