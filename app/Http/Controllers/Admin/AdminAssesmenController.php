<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AssesmenAdminService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminAssesmenController extends Controller
{
    public function __construct(private AssesmenAdminService $service)
    {
    }

    /**
     * Tampilkan halaman Asesmen DASS-21.
     *
     * KEAMANAN & PRIVASI:
     * Halaman ini menampilkan data kesehatan mental mahasiswa yang bersifat rahasia.
     * Akses dibatasi oleh middleware admin.auth (lihat routes/admin/assesmen.php).
     * Riwayat dibaca lewat view_hasil_assesmen_ringkas: alias saja, tanpa nama asli dan tanpa token.
     *
     * Tab default: 'riwayat' ("Daftar Riwayat Asesmen").
     */
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'riwayat'); // 'riwayat' | 'konfigurasi'
        if (!in_array($tab, ['riwayat', 'konfigurasi'], true)) {
            $tab = 'riwayat';
        }

        $totalRespondenFormatted = $this->service->totalRespondenFormatted();

        // hanya muat data untuk tab yang sedang dibuka
        $riwayat      = $tab === 'riwayat' ? $this->service->riwayat() : [];
        $soalDass     = $tab === 'konfigurasi' ? $this->service->soalDass() : [];
        $soalPenyebab = $tab === 'konfigurasi' ? $this->service->soalPenyebab() : [];

        return view('admin.assesmen.index', compact(
            'tab',
            'totalRespondenFormatted',
            'riwayat',
            'soalDass',
            'soalPenyebab'
        ));
    }

    /**
     * Form tambah soal.
     */
    public function create()
    {
        return view('admin.assesmen.create');
    }

    /**
     * Simpan soal baru. Hanya SOAL PENYEBAB yang boleh ditambah.
     * DASS-21 harus tetap 21 butir (7 per skala); soal DASS ke-22 akan membuat
     * endpoint asesmen mobile gagal untuk semua mahasiswa.
     *
     * Dipanggil lewat fetch (JSON) dari public/js/admin/assesmen.js.
     */
    public function store(Request $request)
    {
        if ($request->input('jenis') === 'dass') {
            return $this->balas($request, false, 'Soal DASS-21 tetap 21 butir dan tidak bisa ditambah.', 422);
        }

        $idAdmin = Session::get('admin_id');
        if (!$idAdmin) {
            return $this->balas($request, false, 'Sesi admin tidak valid. Silakan masuk ulang.', 403);
        }

        $data = $request->validate([
            'jenis'                       => ['required', Rule::in(['penyebab'])],
            'pertanyaan'                  => 'required|string|max:500',
            'tipe_jawaban'                => ['required', Rule::in(['skala', 'pilihan_ganda'])],
            'urutan'                      => 'nullable|integer|min:1',
            'aktif'                       => 'sometimes|boolean',
            'tampil_untuk'                => 'required|array|min:1',
            'tampil_untuk.*'              => ['required', Rule::in(['depresi', 'cemas', 'stres'])],
            'kategori_penyebab'           => 'required_if:tipe_jawaban,skala|nullable|string|max:50',
            'label_skala_min'             => 'required_if:tipe_jawaban,skala|nullable|string|max:50',
            'label_skala_maks'            => 'required_if:tipe_jawaban,skala|nullable|string|max:50',
            'opsi'                        => 'required_if:tipe_jawaban,pilihan_ganda|nullable|array|min:2',
            'opsi.*.label'                => 'required|string|max:100',
            'opsi.*.sub_kategori'         => 'nullable|array',
            'opsi.*.sub_kategori.*.label' => 'required|string|max:100',
            'opsi.*.isian'                => 'nullable|boolean',
            'batas_karakter'              => ['nullable', Rule::in([100, 200, 300, 500])],
            'wajib_isi'                   => 'nullable|boolean',
        ], [
            'pertanyaan.required'                  => 'Teks pertanyaan wajib diisi.',
            'pertanyaan.max'                       => 'Teks pertanyaan maksimal 500 karakter.',
            'tipe_jawaban.required'                => 'Tipe jawaban wajib dipilih.',
            'tampil_untuk.required'                => 'Pilih minimal satu skala pada "Tampil untuk skala tertinggi".',
            'tampil_untuk.min'                     => 'Pilih minimal satu skala pada "Tampil untuk skala tertinggi".',
            'kategori_penyebab.required_if'        => 'Pilih satu kategori penyebab untuk soal skala.',
            'label_skala_min.required_if'          => 'Label angka 1 wajib diisi.',
            'label_skala_maks.required_if'         => 'Label angka 5 wajib diisi.',
            'opsi.required_if'                     => 'Tambahkan minimal 2 opsi jawaban.',
            'opsi.min'                             => 'Tambahkan minimal 2 opsi jawaban.',
            'opsi.*.label.required'                => 'Nama opsi tidak boleh kosong.',
            'opsi.*.sub_kategori.*.label.required' => 'Nama sub-kategori tidak boleh kosong.',
            'batas_karakter.in'                    => 'Batas karakter harus 100, 200, 300, atau 500.',
        ]);

        // nomor urut: kosong = otomatis (setelah soal penyebab terakhir)
        $urutan = $data['urutan'] ?? ((int) DB::table('soal')->where('jenis', 'penyebab')->max('urutan') + 1);
        if (DB::table('soal')->where('jenis', 'penyebab')->where('urutan', $urutan)->exists()) {
            throw ValidationException::withMessages([
                'urutan' => "Nomor urut $urutan sudah dipakai soal penyebab lain.",
            ]);
        }

        $baris = [
            'id_user'           => $idAdmin,
            'jenis'             => 'penyebab',
            'pertanyaan'        => trim($data['pertanyaan']),
            'kategori'          => null, // soal penyebab tidak punya subskala DASS
            'bobot'             => 1,
            'urutan'            => $urutan,
            'aktif'             => $data['aktif'] ?? true,
            'tipe_jawaban'      => $data['tipe_jawaban'],
            'kategori_penyebab' => null,
            'label_skala_min'   => null,
            'label_skala_maks'  => null,
            'opsi'              => null,
            'batas_karakter'    => null,
            'wajib_isi'         => false,
            'tampil_untuk'      => json_encode(array_values(array_unique($data['tampil_untuk']))),
        ];

        if ($data['tipe_jawaban'] === 'skala') {
            $kategori = Str::slug($data['kategori_penyebab'], '_');
            if ($kategori === '') {
                throw ValidationException::withMessages(['kategori_penyebab' => 'Nama kategori penyebab tidak valid.']);
            }
            $baris['kategori_penyebab'] = $kategori;
            $baris['label_skala_min']   = trim($data['label_skala_min']);
            $baris['label_skala_maks']  = trim($data['label_skala_maks']);
        } else {
            $opsi = $this->susunOpsi($data['opsi']);
            $baris['opsi'] = json_encode($opsi, JSON_UNESCAPED_UNICODE);

            // batas karakter dan "wajib diisi" hanya berarti jika ada opsi dengan isian singkat
            if (collect($opsi)->contains(fn ($o) => !empty($o['isian']))) {
                $baris['batas_karakter'] = (int) ($data['batas_karakter'] ?? 200);
                $baris['wajib_isi']      = (bool) ($data['wajib_isi'] ?? false);
            }
        }

        DB::table('soal')->insert($baris);

        return $this->balas($request, true, 'Soal penyebab berhasil ditambahkan.', 201);
    }

    /**
     * Form edit soal.
     */
    public function edit(int $id)
    {
        $soal = DB::table('soal')->where('id_soal', $id)->firstOrFail();
        return view('admin.assesmen.edit', compact('soal'));
    }

    /**
     * Simpan perubahan soal.
     * - Soal DASS-21: hanya teks pertanyaan. Skala, bobot, urutan, dan status dikunci
     *   agar rumus tetap valid (tepat 21 butir, 7 per skala, semua aktif).
     * - Soal penyebab: teks pertanyaan dan status aktif.
     */
    public function update(Request $request, int $id)
    {
        $soal = DB::table('soal')->where('id_soal', $id)->first();
        abort_if($soal === null, 404);

        $data = $request->validate([
            'pertanyaan' => 'required|string|max:500',
            'aktif'      => 'sometimes|boolean',
        ], [
            'pertanyaan.required' => 'Teks pertanyaan wajib diisi.',
            'pertanyaan.max'      => 'Teks pertanyaan maksimal 500 karakter.',
        ]);

        $ubah = ['pertanyaan' => trim($data['pertanyaan'])];

        if ($soal->jenis === 'dass') {
            if (array_key_exists('aktif', $data) && !$data['aktif']) {
                return $this->balas($request, false, 'Soal DASS-21 tidak bisa dinonaktifkan. DASS-21 harus tetap 21 butir.', 422);
            }
        } elseif (array_key_exists('aktif', $data)) {
            $ubah['aktif'] = $data['aktif'];
        }

        DB::table('soal')->where('id_soal', $id)->update($ubah);

        return $this->balas($request, true, 'Soal berhasil diperbarui.');
    }

    /**
     * Hapus soal (aksi hapus tetap ada sesuai kesepakatan tim).
     * - Soal DASS-21: ditolak, karena DASS-21 harus tetap 21 butir (7 per skala).
     * - Soal penyebab yang pernah dijawab: dinonaktifkan, tidak dihapus (jawaban tidak boleh hilang).
     * - Soal penyebab yang belum pernah dijawab: boleh dihapus.
     */
    public function destroy(Request $request, int $id)
    {
        $soal = DB::table('soal')->where('id_soal', $id)->first();
        abort_if($soal === null, 404);

        if ($soal->jenis === 'dass') {
            return $this->balas($request, false, 'Soal DASS-21 tidak bisa dihapus. DASS-21 harus tetap 21 butir.', 422);
        }

        if (DB::table('detail_penyebab')->where('id_soal', $id)->exists()) {
            DB::table('soal')->where('id_soal', $id)->update(['aktif' => false]);

            return $this->balas($request, true, 'Soal sudah pernah dijawab, jadi dinonaktifkan (tidak dihapus).');
        }

        DB::table('soal')->where('id_soal', $id)->delete();

        return $this->balas($request, true, 'Soal berhasil dihapus.');
    }

    /**
     * Ubah opsi dari form (hanya label) menjadi struktur tersimpan: kode + label,
     * sub_kategori, dan penanda isian singkat. Kode dibuat dari label (huruf kecil, garis bawah).
     */
    private function susunOpsi(array $opsiForm): array
    {
        $opsi  = [];
        $kodes = [];

        foreach ($opsiForm as $o) {
            $kode = Str::slug($o['label'], '_');
            if ($kode === '' || in_array($kode, $kodes, true)) {
                throw ValidationException::withMessages([
                    'opsi' => 'Nama opsi tidak valid atau dobel: "' . $o['label'] . '".',
                ]);
            }
            $kodes[] = $kode;

            $item = ['kode' => $kode, 'label' => trim($o['label'])];

            if (!empty($o['sub_kategori'])) {
                $subKodes = [];
                $subs     = [];
                foreach ($o['sub_kategori'] as $s) {
                    $subKode = Str::slug($s['label'], '_');
                    if ($subKode === '' || in_array($subKode, $subKodes, true)) {
                        throw ValidationException::withMessages([
                            'opsi' => 'Nama sub-kategori tidak valid atau dobel: "' . $s['label'] . '".',
                        ]);
                    }
                    $subKodes[] = $subKode;
                    $subs[]     = ['kode' => $subKode, 'label' => trim($s['label'])];
                }
                $item['sub_kategori'] = $subs;
            }

            if (!empty($o['isian'])) {
                $item['isian'] = true;
            }

            $opsi[] = $item;
        }

        return $opsi;
    }

    /** Balasan: JSON untuk fetch (Accept: application/json), redirect untuk form biasa. */
    private function balas(Request $request, bool $ok, string $pesan, int $status = 200)
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => $ok, 'message' => $pesan], $status);
        }

        $kembali = redirect()->route('admin.assesmen.index', ['tab' => 'konfigurasi']);

        return $ok ? $kembali->with('success', $pesan) : $kembali->with('error', $pesan);
    }
}
