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
            Schema::table('sesi_konsultasi', function (Blueprint $table) {
                $table->enum('status', ['menunggu', 'berlangsung', 'selesai', 'dibatalkan', 'tidak_hadir'])
                    ->default('menunggu')
                    ->change();
            });

            return;
        }

        DB::statement("
            ALTER TABLE sesi_konsultasi
            MODIFY status ENUM('menunggu', 'berlangsung', 'selesai', 'dibatalkan', 'tidak_hadir')
            NOT NULL DEFAULT 'menunggu'
        ");
    }

    public function down(): void
    {
        if (DB::table('sesi_konsultasi')->where('status', 'tidak_hadir')->exists()) {
            throw new RuntimeException(
                'Migration tidak dapat dibatalkan karena masih ada sesi berstatus tidak_hadir.'
            );
        }

        if (DB::getDriverName() === 'sqlite') {
            Schema::table('sesi_konsultasi', function (Blueprint $table) {
                $table->enum('status', ['menunggu', 'berlangsung', 'selesai', 'dibatalkan'])
                    ->default('menunggu')
                    ->change();
            });

            return;
        }

        DB::statement("
            ALTER TABLE sesi_konsultasi
            MODIFY status ENUM('menunggu', 'berlangsung', 'selesai', 'dibatalkan')
            NOT NULL DEFAULT 'menunggu'
        ");
    }
};
