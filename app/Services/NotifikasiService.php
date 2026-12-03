<?php

namespace App\Services;

use App\Models\Notifikasi;

class NotifikasiService
{
    public function kirim(int $idUser, string $jenis, string $isi, ?int $idSesi = null): Notifikasi
    {
        return Notifikasi::create([
            'id_user'            => $idUser,
            'id_sesi_konsultasi' => $idSesi,
            'jenis'              => $jenis,
            'isi'                => $isi,
        ]);
    }
}
