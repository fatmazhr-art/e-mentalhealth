<?php

namespace App\Services;

use App\Events\StatusSesiBerubah;
use App\Exceptions\KonsultasiException;
use App\Models\JadwalSesi;
use App\Models\SesiKonsultasi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\KetersediaanKonselor;

class KonsultasiService
{
    private const ALUR_STATUS = [
        'menunggu'    => ['berlangsung', 'dibatalkan'],
        'berlangsung' => ['selesai', 'dibatalkan'],
        'selesai'     => [],
        'dibatalkan'  => [],
    ];


    public function pesan(int $idUser, int $idJadwal, int $idKonselor): SesiKonsultasi
    {
        $sesi = DB::transaction(function () use ($idUser, $idJadwal, $idKonselor) {
            $jadwal = JadwalSesi::find($idJadwal);

            if (! $jadwal) {
                throw new KonsultasiException('Jadwal tidak ditemukan.', 404);
            }

            if (Carbon::parse($jadwal->tanggal . ' ' . $jadwal->jam_mulai)->isPast()) {
                throw new KonsultasiException('Jadwal ini sudah lewat.', 422);
            }

            // Kunci baris ketersediaan supaya dua pemesan tidak lolos bersamaan
            $tersedia = KetersediaanKonselor::where('id_jadwal', $idJadwal)
                ->where('id_konselor', $idKonselor)
                ->where('aktif', true)
                ->lockForUpdate()->first();

            if (! $tersedia) {
                throw new KonsultasiException('Konselor tidak tersedia di sesi ini.', 409);
            }

            $aktif = SesiKonsultasi::where('id_jadwal', $idJadwal)->where('status', '!=', 'dibatalkan');

            $jumlahPesanan = (clone $aktif)
                ->where('id_konselor', $idKonselor)
                ->count();

            if ($jumlahPesanan >= 6) {
                throw new KonsultasiException(
                    'Kuota konsultasi konselor pada jadwal ini sudah penuh.',
                    409
                );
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

        StatusSesiBerubah::dispatch($sesi, null, $idUser);

        return $sesi;
    }


    public function ubahStatus(
        int $idSesi,
        string $statusBaru,
        ?string $catatan,
        int $pelakuId
    ): SesiKonsultasi {
        $statusLama = null;

        $sesi = DB::transaction(function () use (
            $idSesi,
            $statusBaru,
            $catatan,
            &$statusLama
        ) {
            $sesi = SesiKonsultasi::lockForUpdate()->find($idSesi);

            if (! $sesi) {
                throw new KonsultasiException('Sesi tidak ditemukan.', 404);
            }

            $statusLama = $sesi->status;

            if (
                $statusBaru !== $statusLama
                && ! in_array(
                    $statusBaru,
                    self::ALUR_STATUS[$statusLama] ?? [],
                    true
                )
            ) {
                throw new KonsultasiException(
                    "Status tidak bisa diubah dari {$statusLama} ke {$statusBaru}.",
                    422
                );
            }

            $sesi->update([
                'status'  => $statusBaru,
                'catatan' => $catatan,
            ]);

            return $sesi;
        });

        if ($statusBaru !== $statusLama) {
            StatusSesiBerubah::dispatch($sesi, $statusLama, $pelakuId);
        }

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
                throw new KonsultasiException(
                    'Hanya sesi berstatus menunggu yang bisa dibatalkan.',
                    422
                );
            }

            $sesi->update([
                'status' => 'dibatalkan',
            ]);

            return $sesi;
        });

        StatusSesiBerubah::dispatch($sesi, 'menunggu', $idUser);

        return $sesi;
    }
}
