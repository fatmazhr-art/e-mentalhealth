<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\KetersediaanKonselor;
use App\Models\SesiKonsultasi;
use App\Models\TemplateSesi;
use App\Services\NotifikasiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CounselorAvailabilityController extends Controller
{
    use ApiResponse;

    public function __construct(
        private NotifikasiService $notifikasi
    ) {}

    public function index(Request $request)
    {
        if ($request->user()->role !== 'konselor') {
            return $this->error('Akses hanya untuk konselor.', null, 403);
        }

        $idKonselor = $request->user()->id_user;

        $ketersediaan = KetersediaanKonselor::where(
            'id_konselor',
            $idKonselor
        )->get()->keyBy('id_template_sesi');

        $data = TemplateSesi::where('aktif', true)
            ->orderBy('jam_mulai')
            ->get()
            ->map(function ($template) use ($ketersediaan) {
                $row = $ketersediaan->get($template->id_template_sesi);

                return [
                    'id_template_sesi' => $template->id_template_sesi,
                    'nama_sesi' => $template->nama_sesi,
                    'jam_mulai' => $template->jam_mulai,
                    'jam_selesai' => $template->jam_selesai,
                    'aktif' => (bool) ($row?->aktif ?? false),
                ];
            })
            ->values();

        return $this->success(
            $data,
            'Berhasil mengambil ketersediaan konselor'
        );
    }

    public function update(Request $request, int $idTemplateSesi)
    {
        if ($request->user()->role !== 'konselor') {
            return $this->error('Akses hanya untuk konselor.', null, 403);
        }

        $validator = Validator::make($request->all(), [
            'aktif' => ['required', 'boolean'],
        ], [
            'aktif.required' => 'Status aktif wajib diisi.',
            'aktif.boolean' => 'Status aktif harus true atau false.',
        ]);

        if ($validator->fails()) {
            return $this->error(
                $validator->errors()->first(),
                $validator->errors(),
                422
            );
        }

        $idKonselor = $request->user()->id_user;
        $aktif = $request->boolean('aktif');

        try {
            $hasil = DB::transaction(function () use (
                $idTemplateSesi,
                $idKonselor,
                $aktif
            ) {
                $template = TemplateSesi::where(
                    'id_template_sesi',
                    $idTemplateSesi
                )->lockForUpdate()->first();

                if (! $template || ! $template->aktif) {
                    return [
                        'error' => 'Template sesi tidak ditemukan atau sudah dinonaktifkan.',
                        'status' => 404,
                    ];
                }

                $ketersediaan = KetersediaanKonselor::where(
                    'id_template_sesi',
                    $idTemplateSesi
                )->where('id_konselor', $idKonselor)
                    ->lockForUpdate()
                    ->first();

                if ($ketersediaan && $ketersediaan->aktif === $aktif) {
                    return [
                        'id_template_sesi' => $idTemplateSesi,
                        'aktif' => $aktif,
                        'dialihkan' => 0,
                        'dibatalkan' => 0,
                    ];
                }

                if (! $ketersediaan) {
                    $ketersediaan = KetersediaanKonselor::create([
                        'id_template_sesi' => $idTemplateSesi,
                        'id_konselor' => $idKonselor,
                        'aktif' => $aktif,
                    ]);
                } else {
                    $ketersediaan->update(['aktif' => $aktif]);
                }

                $jumlahDialihkan = 0;
                $jumlahDibatalkan = 0;

                if (! $aktif) {
                    $konselorPengganti = KetersediaanKonselor::where(
                        'id_template_sesi',
                        $idTemplateSesi
                    )
                        ->where('aktif', true)
                        ->where('id_konselor', '!=', $idKonselor)
                        ->whereHas('konselor', function ($query) {
                            $query->where('role', 'konselor');
                        })
                        ->orderBy('id_konselor')
                        ->lockForUpdate()
                        ->get();

                    $pemesanan = SesiKonsultasi::where(
                        'id_konselor',
                        $idKonselor
                    )
                        ->where('id_template_sesi', $idTemplateSesi)
                        ->where('status', 'menunggu')
                        ->whereDate('tanggal', '>=', today())
                        ->orderBy('id_sesi_konsultasi')
                        ->lockForUpdate()
                        ->get();

                    foreach ($pemesanan as $sesi) {
                        $waktuMulai = Carbon::parse(
                            $sesi->tanggal . ' ' . $template->jam_mulai
                        );

                        // Booking yang waktunya sudah lewat tidak disentuh.
                        if ($waktuMulai->lte(now())) {
                            continue;
                        }

                        $pilihanPengganti = $konselorPengganti
                            ->map(function ($ketersediaan) use (
                                $sesi,
                                $idTemplateSesi
                            ) {
                                $jumlahPesanan = SesiKonsultasi::where(
                                    'tanggal',
                                    $sesi->tanggal
                                )
                                    ->where(
                                        'id_template_sesi',
                                        $idTemplateSesi
                                    )
                                    ->where(
                                        'id_konselor',
                                        $ketersediaan->id_konselor
                                    )
                                    ->where('status', '!=', 'dibatalkan')
                                    ->count();

                                return [
                                    'id_konselor' => $ketersediaan->id_konselor,
                                    'nama' => $ketersediaan->konselor->nama,
                                    'jumlah_pesanan' => $jumlahPesanan,
                                ];
                            })
                            ->filter(fn ($k) => $k['jumlah_pesanan'] < 6)
                            ->sort(function ($a, $b) {
                                return ($a['jumlah_pesanan'] <=> $b['jumlah_pesanan'])
                                    ?: ($a['id_konselor'] <=> $b['id_konselor']);
                            })
                            ->first();

                        if ($pilihanPengganti) {
                            $konselorLama = $idKonselor;

                            $sesi->update([
                                'id_konselor' => $pilihanPengganti['id_konselor'],
                            ]);

                            $tanggal = Carbon::parse($sesi->tanggal)
                                ->translatedFormat('d F Y');

                            $jam = substr($template->jam_mulai, 0, 5);

                            $this->notifikasi->kirim(
                                $sesi->id_user,
                                'sesi_dialihkan',
                                "Konselor untuk sesi tanggal {$tanggal} pukul {$jam} berubah menjadi {$pilihanPengganti['nama']}.",
                                $sesi->id_sesi_konsultasi
                            );

                            $this->notifikasi->kirim(
                                $pilihanPengganti['id_konselor'],
                                'sesi_dialihkan_masuk',
                                "Ada sesi konsultasi yang dialihkan kepadamu pada tanggal {$tanggal} pukul {$jam}.",
                                $sesi->id_sesi_konsultasi
                            );

                            $jumlahDialihkan++;
                        } else {
                            $sesi->update(['status' => 'dibatalkan']);

                            $tanggal = Carbon::parse($sesi->tanggal)
                                ->translatedFormat('d F Y');

                            $jam = substr($template->jam_mulai, 0, 5);

                            $this->notifikasi->kirim(
                                $sesi->id_user,
                                'sesi_dibatalkan',
                                "Sesi konsultasi tanggal {$tanggal} pukul {$jam} dibatalkan karena tidak tersedia konselor pengganti. Silakan pilih sesi lain.",
                                $sesi->id_sesi_konsultasi
                            );

                            $jumlahDibatalkan++;
                        }
                    }
                }

                return [
                    'id_template_sesi' => $idTemplateSesi,
                    'aktif' => $aktif,
                    'dialihkan' => $jumlahDialihkan,
                    'dibatalkan' => $jumlahDibatalkan,
                ];
            });

            if (isset($hasil['error'])) {
                return $this->error(
                    $hasil['error'],
                    null,
                    $hasil['status']
                );
            }

            return $this->success(
                $hasil,
                'Ketersediaan konselor berhasil diperbarui'
            );
        } catch (\Throwable $e) {
            report($e);

            return $this->error(
                'Gagal memperbarui ketersediaan konselor.',
                null,
                500
            );
        }
    }
}
