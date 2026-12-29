<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\HasilAssesmen;
use App\Services\AssesmenService;
use App\Services\PenyebabService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class AsesmenController extends Controller
{
    use ApiResponse;

    public function __construct(private AssesmenService $service, private PenyebabService $penyebab)
    {
    }

    /** GET /assessments/questions (terbuka, tanpa login) */
    public function soal()
    {
        try {
            return $this->success([
                'instruksi'       => config('assesmen.instruksi'),
                'pilihan_jawaban' => config('assesmen.pilihan_jawaban'),
                'soal'            => $this->service->soalDass(),
            ]);
        } catch (RuntimeException $e) {
            report($e);

            return $this->error('Soal asesmen belum siap. Silakan hubungi admin.', null, 500);
        }
    }


    /** POST /assessments (terbuka, tanpa login; pengguna login dikenali lewat token Sanctum) */
    public function simpan(Request $request)
    {
        // Cek token Sanctum secara manual karena route ini terbuka.
        $pengguna = $request->user('sanctum');

        if ($pengguna && $pengguna->role !== 'user') {
            return $this->error('Hanya mahasiswa yang dapat mengisi asesmen.', null, 403);
        }

        // Aturan dasar untuk semua pengisi.
        $aturan = [
            'jawaban'           => 'required|array|size:21',
            'jawaban.*.id_soal' => 'required|integer|distinct',
            'jawaban.*.nilai'   => 'required|integer|between:0,3',
        ];

        // Mahasiswa login hanya mengirim pilihan anonim.
        if ($pengguna) {
            $aturan['anonim'] = 'sometimes|boolean';
        } else {
            // Guest boleh mengisi prodi, tetapi tidak wajib.
            // Jika diisi, prodi harus berasal dari daftar resmi kampus.
            $daftarJurusanProdi = config('kampus.jurusan_prodi', []);
            $semuaProdi = [];

            foreach ($daftarJurusanProdi as $daftarProdi) {
                $semuaProdi = array_merge($semuaProdi, $daftarProdi);
            }

            $aturan['prodi'] = [
                'sometimes',
                'nullable',
                'string',
                Rule::in($semuaProdi),
            ];
        }

        $validated = $request->validate($aturan, [
            'jawaban.required'           => 'Jawaban wajib diisi.',
            'jawaban.array'              => 'Format jawaban tidak valid.',
            'jawaban.size'               => 'Semua 21 pertanyaan wajib dijawab.',
            'jawaban.*.id_soal.required' => 'ID soal wajib diisi.',
            'jawaban.*.id_soal.integer'  => 'ID soal harus berupa angka.',
            'jawaban.*.id_soal.distinct' => 'Satu pertanyaan tidak boleh dijawab dua kali.',
            'jawaban.*.nilai.required'   => 'Nilai jawaban wajib diisi.',
            'jawaban.*.nilai.integer'    => 'Nilai jawaban harus berupa angka bulat.',
            'jawaban.*.nilai.between'    => 'Nilai jawaban harus antara 0 dan 3.',
        ]);

        try {
            $data = $this->service->simpan(
                $validated['jawaban'],
                $pengguna,
                (bool) ($validated['anonim'] ?? false),
                $validated['jurusan'] ?? null,
                $validated['prodi'] ?? null
            );
        } catch (RuntimeException $e) {
            report($e);

            return $this->error('Soal asesmen belum siap. Silakan hubungi admin.', null, 500);
        }

        return $this->success($data, 'Asesmen tersimpan')->setStatusCode(201);
    }

    /**
     * POST /assessments/{uuid}/penyebab (terbuka, tanpa auth:sanctum)
     *
     * Izin ditentukan oleh data hasil, bukan oleh request:
     * - hasil milik pengguna login  : wajib token Sanctum milik pemilik hasil
     * - hasil anonim                : wajib header X-Assessment-Token yang cocok dan belum kedaluwarsa
     * Hasil milik orang lain, token salah/kedaluwarsa, atau penyebab yang sudah tersimpan dijawab 404.
     */
    public function simpanPenyebab(Request $request, HasilAssesmen $hasil)
    {
        if (!$this->penyebab->izinkan($hasil, $request->user('sanctum'), (string) $request->header('X-Assessment-Token'))) {
            return $this->error('Hasil asesmen tidak ditemukan', null, 404);
        }

        $request->validate([
            'jawaban'                => 'required|array|min:1',
            'jawaban.*.id_soal'      => 'required|integer|distinct',
            'jawaban.*.nilai'        => 'nullable|integer|between:1,5',
            'jawaban.*.opsi'         => 'nullable|string|max:100',
            'jawaban.*.sub_kategori' => 'nullable|string|max:50',
            'jawaban.*.isian'        => 'nullable|string|max:1000',
        ], [
            'jawaban.required'           => 'Jawaban wajib diisi.',
            'jawaban.array'              => 'Format jawaban tidak valid.',
            'jawaban.*.id_soal.required' => 'ID soal wajib diisi.',
            'jawaban.*.id_soal.integer'  => 'ID soal harus berupa angka.',
            'jawaban.*.id_soal.distinct' => 'Satu pertanyaan tidak boleh dijawab dua kali.',
            'jawaban.*.nilai.integer'    => 'Nilai skala harus berupa angka bulat.',
            'jawaban.*.nilai.between'    => 'Nilai skala harus antara 1 dan 5.',
            'jawaban.*.isian.max'        => 'Isian terlalu panjang.',
        ]);

        $data = $this->penyebab->simpan($hasil, $request->input('jawaban'));

        return $this->success($data, 'Jawaban penyebab tersimpan')->setStatusCode(201);
    }

    /** GET /assessments/history (wajib login) */
    public function riwayat(Request $request)
    {
        $daftar = HasilAssesmen::where('id_user', $request->user()->getKey())
            ->orderByDesc('tanggal')
            ->limit(100)
            ->get()
            ->map(fn ($h) => $this->service->ringkas($h))
            ->all();

        return $this->success($daftar);
    }

    /** GET /assessments/{uuid} (wajib login, hanya milik sendiri) */
    public function detail(Request $request, HasilAssesmen $hasil)
    {
        // hasil milik orang lain atau hasil anonim dijawab 404, bukan 403, agar keberadaannya tidak bocor
        if ((int) $hasil->id_user !== (int) $request->user()->getKey()) {
            return $this->error('Hasil asesmen tidak ditemukan', null, 404);
        }

        return $this->success($this->service->ringkas($hasil));
    }
}
