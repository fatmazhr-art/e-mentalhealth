<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\TemplateSesi;
use App\Models\KetersediaanKonselor;
use App\Models\SesiKonsultasi;
use Carbon\Carbon;

class ScheduleController extends Controller
{
    use ApiResponse;

    public function index()
    {
        // Rentang minggu berjalan: Senin sampai Minggu.
        $awalMinggu = today()->startOfWeek(Carbon::MONDAY);
        $akhirMinggu = today()->endOfWeek(Carbon::SUNDAY);

        // Ambil semua template sesi yang masih aktif dari admin.
        $templateSesi = TemplateSesi::where('aktif', true)
            ->orderBy('jam_mulai')
            ->get();

        // Ambil konselor yang mengaktifkan template sesi.
        $ketersediaan = KetersediaanKonselor::where('aktif', true)
            ->whereIn('id_template_sesi', $templateSesi->pluck('id_template_sesi'))
            ->whereHas('konselor', function ($query) {
                $query->where('role', 'konselor');
            })
            ->with('konselor:id_user,nama,foto_profil')
            ->get()
            ->groupBy('id_template_sesi');

        // Ambil booking yang belum dibatalkan pada minggu berjalan.
        $pemesanan = SesiKonsultasi::whereBetween('tanggal', [
                $awalMinggu->toDateString(),
                $akhirMinggu->toDateString(),
            ])
            ->where('status', '!=', 'dibatalkan')
            ->whereNotNull('id_template_sesi')
            ->get(['tanggal', 'id_template_sesi', 'id_konselor'])
            ->groupBy(fn ($sesi) =>
                $sesi->tanggal . '_' .
                $sesi->id_template_sesi . '_' .
                $sesi->id_konselor
            );

        $data = collect();

        // Buat daftar sesi untuk setiap tanggal Senin sampai Minggu.
        for (
            $tanggal = $awalMinggu->copy();
            $tanggal->lte($akhirMinggu);
            $tanggal->addDay()
        ) {
            foreach ($templateSesi as $template) {
                $waktuMulai = Carbon::parse(
                    $tanggal->toDateString() . ' ' . $template->jam_mulai
                );

                $konselor = collect(
                    $ketersediaan[$template->id_template_sesi] ?? []
                )->map(function ($k) use ($pemesanan, $tanggal, $template) {
                    $key = $tanggal->toDateString() . '_' .
                        $template->id_template_sesi . '_' .
                        $k->id_konselor;

                    $jumlahPesanan = ($pemesanan[$key] ?? collect())->count();

                    return [
                        'id_konselor' => $k->id_konselor,
                        'nama' => $k->konselor->nama,
                        'foto_url' => $k->konselor->foto_url,
                        'jumlah_pesanan' => $jumlahPesanan,
                        'sisa_kuota' => max(0, 6 - $jumlahPesanan),
                    ];
                })->values();

                $sisaKuota = $konselor->sum('sisa_kuota');

                // Tentukan status sesi.
                if ($waktuMulai->lte(now())) {
                    $status = 'lewat';
                } elseif ($sisaKuota > 0) {
                    $status = 'tersedia';
                } else {
                    $status = 'penuh';
                }

                $data->push([
                    'tanggal' => $tanggal->toDateString(),
                    'id_template_sesi' => $template->id_template_sesi,
                    'nama_sesi' => $template->nama_sesi,
                    'jam_mulai' => $template->jam_mulai,
                    'jam_selesai' => $template->jam_selesai,
                    'konselor' => $konselor,
                    'status' => $status,
                    'sisa_kuota' => $sisaKuota,
                ]);
            }
        }

        return $this->success(
            $data->values(),
            'Berhasil mengambil jadwal konsultasi'
        );
    }
}
