<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\JadwalSesi;
use App\Models\KetersediaanKonselor;
use App\Models\SesiKonsultasi;
use Carbon\Carbon;

class ScheduleController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $jadwal = JadwalSesi::whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')->orderBy('jam_mulai')->get()
            ->filter(fn ($j) => Carbon::parse($j->tanggal . ' ' . $j->jam_mulai)->isFuture());

        $ids = $jadwal->pluck('id_jadwal');

        $aktif = KetersediaanKonselor::where('aktif', true)->whereIn('id_jadwal', $ids)
            ->with('konselor:id_user,nama,foto_profil')->get()->groupBy('id_jadwal');

        $dipesan = SesiKonsultasi::whereIn('id_jadwal', $ids)->where('status', '!=', 'dibatalkan')
            ->get(['id_jadwal', 'id_konselor'])
            ->groupBy('id_jadwal')->map(fn ($g) => $g->pluck('id_konselor')->all());

        $data = $jadwal->map(function ($j) use ($aktif, $dipesan) {
            $terpakai = $dipesan[$j->id_jadwal] ?? [];

            $konselor = collect($aktif[$j->id_jadwal] ?? [])
                ->reject(fn ($k) => in_array($k->id_konselor, $terpakai, true))
                ->map(fn ($k) => [
                    'id_konselor' => $k->id_konselor,
                    'nama'        => $k->konselor->nama,
                    'foto_url'    => $k->konselor->foto_url,
                ])->values();

            return [
                'id_jadwal'   => $j->id_jadwal,
                'tanggal'     => $j->tanggal,
                'jam_mulai'   => $j->jam_mulai,
                'jam_selesai' => $j->jam_selesai,
                'konselor'    => $konselor,
            ];
        })->filter(fn ($j) => $j['konselor']->isNotEmpty())->values();

        return $this->success($data, 'Berhasil mengambil jadwal');
    }
}
