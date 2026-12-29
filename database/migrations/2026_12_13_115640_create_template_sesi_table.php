<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('template_sesi', function (Blueprint $table) {
            $table->id('id_template_sesi');
            $table->string('nama_sesi', 50);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        $waktu = now();

        DB::table('template_sesi')->insert([
            [
                'nama_sesi' => 'Sesi 1',
                'jam_mulai' => '09:00:00',
                'jam_selesai' => '10:00:00',
                'aktif' => true,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ],
            [
                'nama_sesi' => 'Sesi 2',
                'jam_mulai' => '10:00:00',
                'jam_selesai' => '11:00:00',
                'aktif' => true,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ],
            [
                'nama_sesi' => 'Sesi 3',
                'jam_mulai' => '13:00:00',
                'jam_selesai' => '14:00:00',
                'aktif' => true,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('template_sesi');
    }
};
