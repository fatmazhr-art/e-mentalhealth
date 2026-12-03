<?php

namespace App\Services;

use App\Events\StatusSesiBerubah;
use App\Exceptions\KonsultasiException;
use App\Models\JadwalSesi;
use App\Models\SesiKonsultasi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class KonsultasiService
{
    public function pesan(int $idUser, int $idJadwal, int $idKonselor): SesiKonsultasi
    {
        $sesi = DB::transaction(function () use ($idUser, $idJadwal, $idKonselor) {
            // Kunci baris jadwal supaya dua pemesan tidak bisa lolos bersamaan
            $jadwal = JadwalSesi::lockForUpdate()->find($idJadwal);

            if (! $jadwal) {
                throw new KonsultasiException('Jadwal tidak ditemukan.', 404);
            }

            if (Carbon::parse($jadwal->tanggal . ' ' . $jadwal->jam_mulai)->isPast()) {
                throw new KonsultasiException('Jadwal ini sudah lewat.', 422);
            }

            $aktif = SesiKonsultasi::where('id_jadwal', $idJadwal)->where('status', '!=', 'dibatalkan');

            if ((clone $aktif)->count() >= $jadwal->kuota_maksimal) {
                throw new KonsultasiException('Kuota jadwal ini sudah penuh.', 409);
            }

            if ((clone $aktif)->where('id_user', $idUser)->exists()) {
                throw new KonsultasiException('Kamu sudah memesan jadwal ini.', 409);
            }

            return SesiKonsultasi::create([
                'id_jadwal'   => $idJadwal,
                'id_konselor' => $idKonselor,
                'id_user'     => $idUser,
                'status'      => 'menunggu',
            ]);
        });

        // Event dikirim setelah transaction commit
        StatusSesiBerubah::dispatch($sesi, null, $idUser);

        return $sesi;
    }

    public function batalkan(int $idSesi, int $idUser): SesiKonsultasi
    {
        $sesi = DB::transaction(function () use ($idSesi, $idUser) {
            $sesi = SesiKonsultasi::lockForUpdate()
                ->where('id_sesi_konsultasi', $idSesi)
                ->where('id_user', $idUser) // hanya pemilik sesi
                ->first();

            if (! $sesi) {
                throw new KonsultasiException('Sesi tidak ditemukan.', 404);
            }

            if ($sesi->status !== 'menunggu') {
                throw new KonsultasiException('Hanya sesi berstatus menunggu yang bisa dibatalkan.', 422);
            }

            $sesi->update(['status' => 'dibatalkan']);

            return $sesi;
        });

        StatusSesiBerubah::dispatch($sesi, 'menunggu', $idUser);

        return $sesi;
    }
}
