<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\JadwalSesi;
use Carbon\Carbon;

class ScheduleController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $jadwal = JadwalSesi::whereDate('tanggal', '>=', today())
            ->withCount(['sesi as terpakai' => fn ($q) => $q->where('status', '!=', 'dibatalkan')])
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get()
            ->map(fn ($j) => [
                'id_jadwal'      => $j->id_jadwal,
                'tanggal'        => $j->tanggal,
                'jam_mulai'      => $j->jam_mulai,
                'jam_selesai'    => $j->jam_selesai,
                'kuota_maksimal' => $j->kuota_maksimal,
                'kuota_tersisa'  => max(0, $j->kuota_maksimal - $j->terpakai),
            ])
            ->filter(fn ($j) => $j['kuota_tersisa'] > 0 && Carbon::parse($j['tanggal'] . ' ' . $j['jam_mulai'])->isFuture())
            ->values();

        return $this->success($jadwal, 'Berhasil mengambil jadwal');
    }
}
