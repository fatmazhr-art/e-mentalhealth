<?php

namespace App\Listeners;

use App\Events\StatusSesiBerubah;
use App\Services\NotifikasiService;

class BuatNotifikasiSesi
{
    public function __construct(private NotifikasiService $notifikasi) {}

    public function handle(StatusSesiBerubah $event): void
    {
        $sesi = $event->sesi;

        $isi = match ($sesi->status) {
            'menunggu'    => 'Ada permintaan sesi konsultasi baru.',
            'berlangsung' => 'Sesi konsultasi sedang berlangsung.',
            'selesai'     => 'Sesi konsultasi telah selesai.',
            'dibatalkan'  => 'Sesi konsultasi dibatalkan.',
            'tidak_hadir' => 'Sesi konsultasi berakhir karena mahasiswa tidak memulai chat.',
            default       => 'Status sesi konsultasi berubah.',
        };

        collect([$sesi->id_user, $sesi->id_konselor])
            ->unique()
            ->reject(fn ($id) => $event->pelakuId !== null
                && (int) $id === $event->pelakuId)
            ->each(fn ($id) => $this->notifikasi->kirim(
                (int) $id,
                'sesi_' . $sesi->status,
                $isi,
                $sesi->id_sesi_konsultasi,
            ));
    }
}
