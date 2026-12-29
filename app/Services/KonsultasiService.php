<?php

namespace App\Services;

use App\Events\StatusSesiBerubah;
use App\Exceptions\KonsultasiException;
use App\Models\KetersediaanKonselor;
use App\Models\SesiKonsultasi;
use App\Models\TemplateSesi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class KonsultasiService
{
    private const ALUR_STATUS = [
        'menunggu' => ['berlangsung', 'dibatalkan'],
        'berlangsung' => ['selesai', 'dibatalkan'],
        'selesai' => [],
        'dibatalkan' => [],
    ];

    public function pesan(
        int $idUser,
        string $tanggal,
        int $idTemplateSesi
    ): SesiKonsultasi {
        $sesi = DB::transaction(function () use (
            $idUser,
            $tanggal,
            $idTemplateSesi
        ) {
            $tanggalBooking = Carbon::parse($tanggal);

            // Booking hanya boleh untuk minggu berjalan (Senin-Minggu).
            $awalMinggu = today()->startOfWeek(Carbon::MONDAY);
            $akhirMinggu = today()->endOfWeek(Carbon::SUNDAY);

            if (
                $tanggalBooking->lt($awalMinggu) ||
                $tanggalBooking->gt($akhirMinggu)
            ) {
                throw new KonsultasiException(
                    'Pemesanan hanya bisa dilakukan untuk minggu berjalan.',
                    422
                );
            }

            // Kunci template agar proses booking pada sesi yang sama
            // berjalan bergantian dan kuota tidak terlampaui.
            $template = TemplateSesi::where(
                'id_template_sesi',
                $idTemplateSesi
            )->lockForUpdate()->first();

            if (! $template || ! $template->aktif) {
                throw new KonsultasiException(
                    'Template sesi tidak ditemukan atau sudah dinonaktifkan.',
                    404
                );
            }

            // Pastikan waktu sesi belum lewat.
            $waktuMulai = Carbon::parse(
                $tanggal . ' ' . $template->jam_mulai
            );

            if ($waktuMulai->lte(now())) {
                throw new KonsultasiException(
                    'Sesi konsultasi ini sudah lewat.',
                    422
                );
            }

            // Cegah mahasiswa memesan tanggal dan sesi yang sama dua kali.
            $sudahMemesan = SesiKonsultasi::where('id_user', $idUser)
                ->whereDate('tanggal', $tanggal)
                ->where('id_template_sesi', $idTemplateSesi)
                ->where('status', '!=', 'dibatalkan')
                ->exists();

            if ($sudahMemesan) {
                throw new KonsultasiException(
                    'Kamu sudah memesan sesi ini pada tanggal tersebut.',
                    409
                );
            }

            // Ambil semua konselor yang sedang ON untuk template ini.
            $konselorAktif = KetersediaanKonselor::where(
                'id_template_sesi',
                $idTemplateSesi
            )
                ->where('aktif', true)
                ->whereHas('konselor', function ($query) {
                    $query->where('role', 'konselor');
                })
                ->orderBy('id_konselor')
                ->lockForUpdate()
                ->get();

            if ($konselorAktif->isEmpty()) {
                throw new KonsultasiException(
                    'Belum ada konselor yang membuka sesi ini.',
                    409
                );
            }

            $idKonselorAktif = $konselorAktif
                ->pluck('id_konselor');

            // Hitung booking masing-masing konselor pada tanggal
            // dan template sesi yang dipilih.
            $jumlahPesanan = SesiKonsultasi::select(
                'id_konselor',
                DB::raw('COUNT(*) as total')
            )
                ->whereDate('tanggal', $tanggal)
                ->where('id_template_sesi', $idTemplateSesi)
                ->where('status', '!=', 'dibatalkan')
                ->whereIn('id_konselor', $idKonselorAktif)
                ->groupBy('id_konselor')
                ->pluck('total', 'id_konselor');

            // Pilih konselor dengan booking paling sedikit.
            // Jika jumlahnya sama, pilih ID konselor terkecil.
            $konselorTerpilih = $konselorAktif
                ->sort(function ($a, $b) use ($jumlahPesanan) {
                    $jumlahA = (int) $jumlahPesanan->get(
                        $a->id_konselor,
                        0
                    );

                    $jumlahB = (int) $jumlahPesanan->get(
                        $b->id_konselor,
                        0
                    );

                    return ($jumlahA <=> $jumlahB)
                        ?: ($a->id_konselor <=> $b->id_konselor);
                })
                ->first();

            $jumlahBookingKonselor = (int) $jumlahPesanan->get(
                $konselorTerpilih->id_konselor,
                0
            );

            if ($jumlahBookingKonselor >= 6) {
                throw new KonsultasiException(
                    'Kuota seluruh konselor pada sesi ini sudah penuh.',
                    409
                );
            }

            // Simpan booking dengan konselor hasil alokasi sistem.
            return SesiKonsultasi::create([
                'id_jadwal' => null,
                'tanggal' => $tanggal,
                'id_template_sesi' => $idTemplateSesi,
                'id_konselor' => $konselorTerpilih->id_konselor,
                'id_user' => $idUser,
                'status' => 'menunggu',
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
                throw new KonsultasiException(
                    'Sesi tidak ditemukan.',
                    404
                );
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
                'status' => $statusBaru,
                'catatan' => $catatan,
            ]);

            return $sesi;
        });

        if ($statusBaru !== $statusLama) {
            StatusSesiBerubah::dispatch(
                $sesi,
                $statusLama,
                $pelakuId
            );
        }

        return $sesi;
    }


    public function batalkan(int $idSesi, int $idUser): SesiKonsultasi
    {
        $sesi = DB::transaction(function () use ($idSesi, $idUser) {
            $sesi = SesiKonsultasi::lockForUpdate()
                ->where('id_sesi_konsultasi', $idSesi)
                ->where('id_user', $idUser)
                ->first();

            if (! $sesi) {
                throw new KonsultasiException(
                    'Sesi tidak ditemukan.',
                    404
                );
            }

            if ($sesi->status !== 'menunggu') {
                throw new KonsultasiException(
                    'Hanya sesi berstatus menunggu yang bisa dibatalkan.',
                    422
                );
            }

            $template = TemplateSesi::find($sesi->id_template_sesi);

            if (! $template) {
                throw new KonsultasiException(
                    'Template sesi tidak ditemukan.',
                    404
                );
            }

            $waktuMulai = Carbon::parse(
                $sesi->tanggal . ' ' . $template->jam_mulai
            );

            if ($waktuMulai->lte(now())) {
                throw new KonsultasiException(
                    'Sesi tidak bisa dibatalkan karena sudah memasuki waktu sesi.',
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
