<?php

namespace App\Events;

use App\Models\SesiKonsultasi;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StatusSesiBerubah
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public SesiKonsultasi $sesi,
        public ?string $statusLama,
        public int $pelakuId, // yang melakukan aksi, tidak ikut dinotifikasi
    ) {}
}
