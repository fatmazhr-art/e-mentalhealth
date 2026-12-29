<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Memperbesar kolom agar dapat menyimpan beberapa kategori penyebab dalam JSON.
     */
    public function up(): void
    {
        Schema::table('hasil_assesmen', function (Blueprint $table) {
            $table->text('kategori_penyebab')->nullable()->change();
        });
    }

    /**
     * Tidak mengecilkan kolom saat rollback agar data JSON tidak terpotong.
     */
    public function down(): void
    {
        // Sengaja dibiarkan TEXT demi keamanan data.
    }
};
