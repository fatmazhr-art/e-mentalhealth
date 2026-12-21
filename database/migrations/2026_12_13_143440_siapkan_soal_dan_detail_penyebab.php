<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. kolom baru di soal (jenis dan kategori nullable sudah ada dari migration 000006)
        Schema::table('soal', function (Blueprint $table) {
            if (!Schema::hasColumn('soal', 'urutan')) {
                $table->unsignedSmallInteger('urutan')->default(0);      // DASS: 1..21
            }
            if (!Schema::hasColumn('soal', 'aktif')) {
                $table->boolean('aktif')->default(true);
            }

            // konfigurasi soal penyebab (kosong untuk soal DASS)
            if (!Schema::hasColumn('soal', 'tipe_jawaban')) {
                $table->string('tipe_jawaban', 20)->nullable();          // 'skala' | 'pilihan_ganda'
            }
            if (!Schema::hasColumn('soal', 'kategori_penyebab')) {
                $table->string('kategori_penyebab', 30)->nullable();     // tugas_akhir | magang | lainnya (tipe skala)
            }
            if (!Schema::hasColumn('soal', 'label_skala_min')) {
                $table->string('label_skala_min', 50)->nullable();       // label angka 1
            }
            if (!Schema::hasColumn('soal', 'label_skala_maks')) {
                $table->string('label_skala_maks', 50)->nullable();      // label angka 5
            }
            if (!Schema::hasColumn('soal', 'opsi')) {
                $table->json('opsi')->nullable();                        // pilihan ganda, termasuk sub-kategori "Lainnya"
            }
            if (!Schema::hasColumn('soal', 'batas_karakter')) {
                $table->unsignedSmallInteger('batas_karakter')->nullable();
            }
            if (!Schema::hasColumn('soal', 'wajib_isi')) {
                $table->boolean('wajib_isi')->default(false);
            }
            if (!Schema::hasColumn('soal', 'tampil_untuk')) {
                $table->json('tampil_untuk')->nullable();                // ["depresi","cemas","stres"]
            }
        });

        // 2. satu jawaban per soal per sesi
        Schema::table('detail_jawaban', function (Blueprint $table) {
            $table->unique(['id_sesi', 'id_soal'], 'detail_jawaban_sesi_soal_unique');
        });

        // 3. jawaban soal penyebab (detail_jawaban tetap murni DASS-21)
        Schema::create('detail_penyebab', function (Blueprint $table) {
            $table->id('id_detail_penyebab');
            $table->foreignId('id_sesi')->constrained('hasil_assesmen', 'id_sesi')->cascadeOnDelete();
            $table->foreignId('id_soal')->constrained('soal', 'id_soal')->cascadeOnDelete();
            $table->unsignedTinyInteger('nilai_skala')->nullable();      // 1..5
            $table->string('opsi', 100)->nullable();                     // pilihan ganda
            $table->string('sub_kategori', 50)->nullable();              // hanya jika opsi = "lainnya"
            $table->string('isian', 200)->nullable();                    // isian singkat
            $table->unique(['id_sesi', 'id_soal'], 'detail_penyebab_sesi_soal_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_penyebab');

        Schema::table('detail_jawaban', function (Blueprint $table) {
            $table->dropUnique('detail_jawaban_sesi_soal_unique');
        });

        // jenis dan kategori nullable milik migration 2026_11_24_000006, jadi tidak disentuh di sini.
        Schema::table('soal', function (Blueprint $table) {
            $table->dropColumn([
                'urutan', 'aktif', 'tipe_jawaban', 'kategori_penyebab',
                'label_skala_min', 'label_skala_maks', 'opsi',
                'batas_karakter', 'wajib_isi', 'tampil_untuk',
            ]);
        });
    }
};
