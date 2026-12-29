<?php

namespace App\Services;

use App\Models\HasilAssesmen;
use App\Models\Pengguna;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Tahap 3 asesmen: menyimpan jawaban soal penyebab dan menentukan penyebab utama.
 * Tidak memengaruhi skor, kategori, atau subskala dominan DASS-21 (hanya mengisi
 * kategori_penyebab dan detail_penyebab). Aturan lengkap: docs/DASS-21_Panduan_Skoring.md
 */
class PenyebabService
{
    public function __construct(private PenyebabUtama $penyebabUtama)
    {
    }

    /**
     * Siapa yang boleh mengirim jawaban penyebab untuk hasil ini.
     * Ditentukan oleh data hasil, bukan oleh request:
     * - penyebab sudah tersimpan        : tidak boleh lagi (token hangus)
     * - hasil milik pengguna login      : hanya pemiliknya (token Sanctum)
     * - hasil anonim                    : hanya pemegang token yang cocok dan belum kedaluwarsa
     */
    public function izinkan(HasilAssesmen $hasil, ?Pengguna $pengguna, string $token): bool
    {
        if ($hasil->penyebab_diisi_at) {
            return false;
        }

        if ($hasil->id_user) {
            return $pengguna !== null && (int) $pengguna->getKey() === (int) $hasil->id_user;
        }

        return $token !== ''
            && $hasil->token_hash !== null
            && $hasil->token_kadaluarsa !== null
            && $hasil->token_kadaluarsa->isFuture()
            && hash_equals($hasil->token_hash, hash('sha256', $token));
    }

    /**
     * @param array<int,array<string,mixed>> $jawaban  tiap item: id_soal, lalu nilai (skala) atau opsi/sub_kategori/isian
     * @throws ValidationException jika jawaban tidak lengkap atau tidak sah
     */
    public function simpan(HasilAssesmen $hasil, array $jawaban): array
    {
        $dominan = $hasil->dominan ? explode(',', $hasil->dominan) : [];
        if ($dominan === []) {
            throw ValidationException::withMessages(['jawaban' => 'Hasil ini tidak memiliki soal penyebab.']);
        }

        $soal = $this->soalBerlaku($dominan);
        if ($soal->isEmpty()) {
            throw ValidationException::withMessages(['jawaban' => 'Belum ada soal penyebab yang aktif.']);
        }

        // periksa tiap jawaban terhadap soalnya
        $perSoal = [];
        foreach ($jawaban as $item) {
            $id = (int) $item['id_soal'];
            $s  = $soal->get($id);
            if ($s === null) {
                throw ValidationException::withMessages([
                    'jawaban' => 'Ada pertanyaan yang tidak dikenali atau tidak berlaku untuk hasil ini.',
                ]);
            }
            $perSoal[$id] = $this->periksaJawaban($s, $item);
        }

        $belum = $soal->count() - count($perSoal);
        if ($belum > 0) {
            throw ValidationException::withMessages(['jawaban' => "Masih ada $belum pertanyaan yang belum dijawab."]);
        }

        // rata-rata nilai skala per kategori penyebab
        $jumlah = [];
        $banyak = [];
        foreach ($perSoal as $id => $j) {
            $s = $soal->get($id);
            if ($s->tipe_jawaban !== 'skala' || !$s->kategori_penyebab) {
                continue;
            }
            $jumlah[$s->kategori_penyebab] = ($jumlah[$s->kategori_penyebab] ?? 0) + $j['nilai_skala'];
            $banyak[$s->kategori_penyebab] = ($banyak[$s->kategori_penyebab] ?? 0) + 1;
        }
        $rata = [];
        foreach ($jumlah as $kategori => $total) {
            $rata[$kategori] = $total / $banyak[$kategori];
        }

        // pilihan langsung: soal pilihan ganda pertama (urutan terkecil) = "paling membebani"
        $soalLangsung = $soal->first(fn ($s) => $s->tipe_jawaban === 'pilihan_ganda');
        $langsung     = $soalLangsung ? $perSoal[(int) $soalLangsung->id_soal] : null;

        $utama = $this->penyebabUtama->tentukan($rata, $langsung['opsi'] ?? null);

        // simpan semua jawaban dan penyebab utama sekaligus
        DB::transaction(function () use ($hasil, $perSoal, $utama) {
            // kunci baris agar dua permintaan bersamaan tidak sama-sama menyimpan
            $baris = DB::table('hasil_assesmen')->where('id_sesi', $hasil->id_sesi)->lockForUpdate()->first();
            if ($baris === null || $baris->penyebab_diisi_at !== null) {
                throw ValidationException::withMessages(['jawaban' => 'Jawaban penyebab untuk hasil ini sudah tersimpan.']);
            }

            $isi = [];
            foreach ($perSoal as $id => $j) {
                $isi[] = [
                    'id_sesi'      => $hasil->id_sesi,
                    'id_soal'      => $id,
                    'nilai_skala'  => $j['nilai_skala'],
                    'opsi'         => $j['opsi'],
                    'sub_kategori' => $j['sub_kategori'],
                    'isian'        => $j['isian'],
                ];
            }
            DB::table('detail_penyebab')->insert($isi);

            DB::table('hasil_assesmen')->where('id_sesi', $hasil->id_sesi)->update([
                'kategori_penyebab' => $utama['kode'] === []
                    ? null
                    : json_encode($utama['kode'], JSON_UNESCAPED_UNICODE),
                'penyebab_diisi_at' => now(),
                'token_hash'        => null, // token hangus setelah penyebab tersimpan
                'token_kadaluarsa'  => null,
            ]);
        });

        return $this->susunRespons($hasil, $rata, $utama, $soalLangsung, $langsung);
    }

    /** Soal penyebab aktif yang berlaku untuk subskala dominan (aturan sama dengan soal_penyebab di POST /assessments). */
    private function soalBerlaku(array $dominan): Collection
    {
        return DB::table('soal')
            ->where('jenis', 'penyebab')->where('aktif', true)
            ->orderBy('urutan')
            ->get()
            ->filter(function ($s) use ($dominan) {
                $tampil = $s->tampil_untuk ? json_decode($s->tampil_untuk, true) : null;

                return $tampil === null || array_intersect($dominan, $tampil) !== [];
            })
            ->keyBy(fn ($s) => (int) $s->id_soal);
    }

    /** Periksa satu jawaban sesuai tipe soalnya. Mengembalikan kolom untuk detail_penyebab. */
    private function periksaJawaban(object $s, array $item): array
    {
        $kunci = 'jawaban.' . $s->id_soal;

        if ($s->tipe_jawaban === 'skala') {
            if (!isset($item['nilai'])) {
                throw ValidationException::withMessages([$kunci => 'Nilai 1 sampai 5 wajib diisi untuk: "' . $s->pertanyaan . '"']);
            }

            return ['nilai_skala' => (int) $item['nilai'], 'opsi' => null, 'sub_kategori' => null, 'isian' => null];
        }

        // pilihan ganda
        $daftar  = $s->opsi ? json_decode($s->opsi, true) : [];
        $kode    = $item['opsi'] ?? null;
        $dipilih = collect($daftar ?: [])->firstWhere('kode', $kode);
        if ($kode === null || $dipilih === null) {
            throw ValidationException::withMessages([$kunci => 'Pilihan jawaban tidak valid untuk: "' . $s->pertanyaan . '"']);
        }

        $sub = null;
        if (!empty($dipilih['sub_kategori'])) {
            $sub = $item['sub_kategori'] ?? null;
            if ($sub === null || !collect($dipilih['sub_kategori'])->contains('kode', $sub)) {
                throw ValidationException::withMessages([$kunci => 'Pilih salah satu sub-kategori untuk "' . $dipilih['label'] . '".']);
            }
        } elseif (!empty($item['sub_kategori'])) {
            throw ValidationException::withMessages([$kunci => 'Sub-kategori tidak berlaku untuk pilihan "' . $dipilih['label'] . '".']);
        }

        $isian = isset($item['isian']) ? trim((string) $item['isian']) : '';
        if (!empty($dipilih['isian'])) {
            $batas = (int) ($s->batas_karakter ?: 200);
            if (mb_strlen($isian) > $batas) {
                throw ValidationException::withMessages([$kunci => "Isian maksimal $batas karakter."]);
            }
            if ($s->wajib_isi && $isian === '') {
                throw ValidationException::withMessages([$kunci => 'Isian singkat wajib diisi.']);
            }
        } elseif ($isian !== '') {
            throw ValidationException::withMessages([$kunci => 'Isian tidak berlaku untuk pilihan "' . $dipilih['label'] . '".']);
        }

        return [
            'nilai_skala'  => null,
            'opsi'         => $kode,
            'sub_kategori' => $sub,
            'isian'        => $isian !== '' ? $isian : null,
        ];
    }

    private function susunRespons(HasilAssesmen $hasil, array $rata, array $utama, ?object $soalLangsung, ?array $langsung): array
    {

        $daftarRata = [];

        uksort($rata, function ($a, $b) use ($rata) {
            return ($rata[$b] <=> $rata[$a])
                ?: strcmp($a, $b);
        });
        foreach ($rata as $kode => $nilai) {
            $daftarRata[] = ['kode' => $kode, 'label' => $this->labelKategori($kode), 'rata_rata' => round($nilai, 2)];
        }

        $pilihan = null;
        if ($soalLangsung && $langsung) {
            $opsi = collect(json_decode($soalLangsung->opsi, true) ?: [])->firstWhere('kode', $langsung['opsi']);
            $sub  = collect($opsi['sub_kategori'] ?? [])->firstWhere('kode', $langsung['sub_kategori']);
            $pilihan = [
                'kode'         => $langsung['opsi'],
                'label'        => $opsi['label'] ?? $langsung['opsi'],
                'sub_kategori' => $sub['label'] ?? null,
            ];
        }

        return [
            'uuid'             => $hasil->uuid,
            'penyebab_utama'   => array_map(
                fn ($kode) => [
                    'kode'  => $kode,
                    'label' => $this->labelKategori($kode),
                ],
                $utama['kode']
            ),
            'seri'             => $utama['seri'],
            'rata_rata'        => $daftarRata,
            'pilihan_langsung' => $pilihan,       // jawaban mahasiswa pada soal "paling membebani"
        ];
    }

    private function labelKategori(string $kode): string
    {
        return config('assesmen.label_penyebab')[$kode] ?? Str::headline($kode);
    }
}
