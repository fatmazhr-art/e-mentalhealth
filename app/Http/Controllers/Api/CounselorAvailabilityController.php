<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\KonsultasiException;
use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\JadwalSesi;
use App\Models\KetersediaanKonselor;
use App\Models\SesiKonsultasi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CounselorAvailabilityController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $id = $request->user()->id_user;

        $aktif = KetersediaanKonselor::where('id_konselor', $id)->pluck('aktif', 'id_jadwal');
        $dipesan = SesiKonsultasi::where('id_konselor', $id)
            ->where('status', '!=', 'dibatalkan')
            ->pluck('id_jadwal')->all();

        $data = JadwalSesi::whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')->orderBy('jam_mulai')->get()
            ->filter(fn ($j) => Carbon::parse($j->tanggal . ' ' . $j->jam_mulai)->isFuture())
            ->map(fn ($j) => [
                'id_jadwal'   => $j->id_jadwal,
                'tanggal'     => $j->tanggal,
                'jam_mulai'   => $j->jam_mulai,
                'jam_selesai' => $j->jam_selesai,
                'aktif'       => (bool) ($aktif[$j->id_jadwal] ?? false),
                'sudah_dipesan' => in_array($j->id_jadwal, $dipesan, true),
            ])
            ->values();

        return $this->success($data, 'Berhasil mengambil ketersediaan');
    }

    public function update(Request $request, int $idJadwal)
    {
        $validator = Validator::make($request->all(), ['aktif' => 'required|boolean'], [
            'aktif.required' => 'Status aktif wajib diisi.',
            'aktif.boolean'  => 'Status aktif harus true atau false.',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), $validator->errors(), 422);
        }

        $idKonselor = $request->user()->id_user;
        $aktif = $request->boolean('aktif');

        $jadwal = JadwalSesi::find($idJadwal);
        if (! $jadwal) {
            return $this->error('Jadwal tidak ditemukan.', null, 404);
        }
        if (Carbon::parse($jadwal->tanggal . ' ' . $jadwal->jam_mulai)->isPast()) {
            return $this->error('Jadwal ini sudah lewat.', null, 422);
        }

        try {
            if ($aktif) {
                KetersediaanKonselor::updateOrCreate(
                    ['id_jadwal' => $idJadwal, 'id_konselor' => $idKonselor],
                    ['aktif' => true]
                );
            } else {
                DB::transaction(function () use ($idJadwal, $idKonselor) {
                    $row = KetersediaanKonselor::where('id_jadwal', $idJadwal)
                        ->where('id_konselor', $idKonselor)->lockForUpdate()->first();

                    if (! $row) {
                        return;
                    }

                    $dipesan = SesiKonsultasi::where('id_jadwal', $idJadwal)
                        ->where('id_konselor', $idKonselor)
                        ->where('status', '!=', 'dibatalkan')->exists();

                    if ($dipesan) {
                        throw new KonsultasiException('Sesi ini sudah dipesan, tidak bisa dinonaktifkan.', 409);
                    }

                    $row->update(['aktif' => false]);
                });
            }
        } catch (KonsultasiException $e) {
            return $this->error($e->getMessage(), null, $e->getCode() ?: 422);
        }

        return $this->success(['id_jadwal' => $idJadwal, 'aktif' => $aktif], 'Ketersediaan diperbarui');
    }
}
