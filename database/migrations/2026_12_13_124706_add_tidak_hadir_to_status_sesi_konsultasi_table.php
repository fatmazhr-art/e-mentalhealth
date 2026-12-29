<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE sesi_konsultasi
            MODIFY status ENUM(
                'menunggu',
                'berlangsung',
                'selesai',
                'dibatalkan',
                'tidak_hadir'
            ) NOT NULL DEFAULT 'menunggu'
        ");
    }

    public function down(): void
    {
        $adaTidakHadir = DB::table('sesi_konsultasi')
            ->where('status', 'tidak_hadir')
            ->exists();

        if ($adaTidakHadir) {
            throw new RuntimeException(
                'Migration tidak dapat dibatalkan karena masih ada sesi berstatus tidak_hadir.'
            );
        }

        DB::statement("
            ALTER TABLE sesi_konsultasi
            MODIFY status ENUM(
                'menunggu',
                'berlangsung',
                'selesai',
                'dibatalkan'
            ) NOT NULL DEFAULT 'menunggu'
        ");
    }
};
