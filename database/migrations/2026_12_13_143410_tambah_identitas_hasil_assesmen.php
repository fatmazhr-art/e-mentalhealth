<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. id_user boleh kosong agar hasil anonim bisa disimpan.
        //    Lepas FK, ubah kolom, lalu pasang FK lagi (perilaku hapus tetap cascade).
        Schema::table('hasil_assesmen', function (Blueprint $table) {
            $table->dropForeign(['id_user']);
        });
        Schema::table('hasil_assesmen', function (Blueprint $table) {
            $table->unsignedBigInteger('id_user')->nullable()->change();
        });
        Schema::table('hasil_assesmen', function (Blueprint $table) {
            $table->foreign('id_user')->references('id_user')->on('pengguna')->cascadeOnDelete();
        });

        // 2. Kolom baru.
        Schema::table('hasil_assesmen', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->unique();           // pengenal di URL
            $table->char('token_hash', 64)->nullable()->index();  // sha256 token anonim (token asli tidak disimpan)
            $table->timestamp('token_kadaluarsa')->nullable();
            $table->timestamp('penyebab_diisi_at')->nullable();   // penanda penyebab sudah tersimpan

            // kode kategori per subskala: normal, ringan, sedang, berat, sangat_berat
            $table->string('kategori_depresi', 20)->nullable();
            $table->string('kategori_cemas', 20)->nullable();
            $table->string('kategori_stres', 20)->nullable();

            // subskala dominan: 'stres', 'depresi,cemas', dst.; kosong = semua Normal
            $table->string('dominan', 30)->nullable();
        });

        // Tim memakai migrate:fresh --seed, jadi baris contoh lama dibuat ulang oleh seeder.
        // Pastikan seeder hasil asesmen mengisi uuid (Str::uuid()) dan kolom kategori baru.
    }

    public function down(): void
    {
        Schema::table('hasil_assesmen', function (Blueprint $table) {
            $table->dropUnique(['uuid']);
            $table->dropIndex(['token_hash']);
            $table->dropColumn([
                'uuid', 'token_hash', 'token_kadaluarsa', 'penyebab_diisi_at',
                'kategori_depresi', 'kategori_cemas', 'kategori_stres', 'dominan',
            ]);
        });

        // Mengembalikan id_user menjadi NOT NULL: hasil anonim tidak punya pemilik,
        // jadi baris itu terpaksa dihapus.
        DB::table('hasil_assesmen')->whereNull('id_user')->delete();

        Schema::table('hasil_assesmen', function (Blueprint $table) {
            $table->dropForeign(['id_user']);
        });
        Schema::table('hasil_assesmen', function (Blueprint $table) {
            $table->unsignedBigInteger('id_user')->nullable(false)->change();
        });
        Schema::table('hasil_assesmen', function (Blueprint $table) {
            $table->foreign('id_user')->references('id_user')->on('pengguna')->cascadeOnDelete();
        });
    }
};
