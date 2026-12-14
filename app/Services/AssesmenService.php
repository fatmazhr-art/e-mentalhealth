<?php

namespace App\Services;

use App\Models\HasilAssesmen;
use App\Models\Pengguna;
use Illuminate\Support\Carbon; 
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

/**
 * Logika alur asesmen (ambil soal, simpan hasil, susun respons).
 * Rumus skor ada di AssesmenScoring; di sini hanya alur dan penyimpanan.
 * Aturan lengkap: docs/DASS-21_Panduan_Skoring.md bagian 8.
 */
class AssesmenService
{
    public function __construct(private AssesmenScoring $scoring)
    {
    }

    /** 21 soal DASS aktif untuk mahasiswa. Subskala sengaja tidak dikirim ke aplikasi. */
    public function soalDass(): array
    {
        $this->petaSoalDass(); // gagal lebih awal jika data soal rusak

        return DB::table('soal')
            ->where('jenis', 'dass')->where('aktif', true)
            ->orderBy('urutan')
            ->get(['id_soal', 'urutan', 'pertanyaan'])
            ->map(fn ($s) => [
                'id_soal'    => (int) $s->id_soal,
                'urutan'     => (int) $s->urutan,
                'pertanyaan' => $s->pertanyaan,
            ])
            ->all();
    }

    /**
     * Tahap 2: hitung dan simpan hasil.
     *
     * @param array<int,array{id_soal:int|string,nilai:int|string}> $jawaban
     * @param Pengguna|null $pengguna null = pengguna anonim (tanpa login)
     */
    public function simpan(array $jawaban, ?Pengguna $pengguna): array
    {
        $peta = $this->petaSoalDass();     // urutan => id_soal
        $urutanDariSoal = array_flip($peta); // id_soal => urutan

        // ubah jawaban per id_soal menjadi jawaban per nomor butir (1..21)
        $perButir = [];
        foreach ($jawaban as $item) {
            $idSoal = (int) $item['id_soal'];
            if (!isset($urutanDariSoal[$idSoal])) {
                throw ValidationException::withMessages([
                    'jawaban' => 'Ada pertanyaan yang tidak dikenali. Muat ulang soal lalu coba lagi.',
                ]);
            }
            $perButir[$urutanDariSoal[$idSoal]] = (int) $item['nilai'];
        }

        try {
            $hasil = $this->scoring->hitung($perButir);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'jawaban' => 'Semua 21 pertanyaan wajib dijawab dengan nilai 0 sampai 3.',
            ]);
        }

        $anonim     = $pengguna === null;
        $token      = $anonim ? Str::random(64) : null; // token asli hanya dikirim sekali; yang disimpan hash-nya
        $sub        = $hasil['subskala'];
        $adaDominan = $hasil['dominan'] !== [];

        // hasil dan semua jawaban tersimpan bersama, atau tidak sama sekali
        $record = DB::transaction(function () use ($pengguna, $hasil, $sub, $adaDominan, $token, $perButir, $peta) {
            $rec = HasilAssesmen::create([
                'id_user'          => $pengguna?->getKey(),
                'tanggal'          => now(),
                'kategori_hasil'   => $hasil['kategori_hasil'],
                'skor_stress'      => $sub['stres']['skor'],
                'skor_depresi'     => $sub['depresi']['skor'],
                'skor_cemas'       => $sub['cemas']['skor'],
                'kategori_depresi' => $sub['depresi']['kode'],
                'kategori_cemas'   => $sub['cemas']['kode'],
                'kategori_stres'   => $sub['stres']['kode'],
                'dominan'          => $adaDominan ? implode(',', $hasil['dominan']) : null,
                'uuid'             => (string) Str::uuid(),
                'token_hash'       => $token ? hash('sha256', $token) : null,
                'token_kadaluarsa' => $token ? now()->addMinutes(config('assesmen.token_menit')) : null,
            ]);

            $baris = [];
            foreach ($perButir as $no => $nilai) {
                $baris[] = [
                    'id_sesi'      => $rec->id_sesi,
                    'id_soal'      => $peta[$no],
                    'jawaban_skor' => $nilai, // nilai mentah 0..3 per butir
                ];
            }
            DB::table('detail_jawaban')->insert($baris);

            return $rec;
        });

        $respons = $this->ringkas($record);
        $respons['rekomendasi']['perlu_login'] = $anonim && $respons['rekomendasi']['konseling'];
        $respons['soal_penyebab'] = $adaDominan ? $this->soalPenyebab($hasil['dominan']) : [];

        if ($anonim) {
            $respons['token']             = $token; // dikirim sekali, simpan sementara di aplikasi
            $respons['token_kedaluwarsa'] = $record->token_kadaluarsa->toIso8601String();
        }

        return $respons;
    }

    /** Ringkasan hasil dari baris hasil_assesmen (dipakai POST, riwayat, dan detail). */
    public function ringkas(HasilAssesmen $h): array
    {
        $label = config('assesmen.label');
        $kode  = config('assesmen.kode_kategori');

        $subskala = [];
        foreach (config('assesmen.kolom_skor') as $sub => $kolomSkor) {
            $kodeKategori = $h->{'kategori_' . $sub};
            $idx = array_search($kodeKategori, $kode, true);

            $subskala[$sub] = [
                'skor'     => (int) $h->{$kolomSkor}, // skor akhir (sudah dikali 2)
                'kode'     => $kodeKategori,
                'kategori' => $idx === false ? null : $label[$idx],
            ];
        }

        $idxHasil = array_search($h->kategori_hasil, $kode, true);
        $dominan  = $h->dominan ? explode(',', $h->dominan) : [];

        return [
            'uuid'    => $h->uuid,
            'tanggal' => $h->tanggal ? Carbon::parse($h->tanggal)->toIso8601String() : null,
            'hasil'   => [
                'kategori_hasil' => $h->kategori_hasil,
                'kategori'       => $idxHasil === false ? null : $label[$idxHasil],
                'dominan'        => array_map(fn ($k) => [
                    'kode'  => $k,
                    'label' => config('assesmen.label_subskala')[$k] ?? $k,
                ], $dominan),
                'subskala'       => $subskala,
            ],
            'rekomendasi' => [
                'konseling' => $idxHasil !== false && $idxHasil >= config('assesmen.ambang_konseling'),
            ],
            'penyebab_utama' => $h->kategori_penyebab,
        ];
    }

    /** Soal penyebab aktif yang cocok dengan subskala dominan. */
    private function soalPenyebab(array $dominan): array
    {
        return DB::table('soal')
            ->where('jenis', 'penyebab')->where('aktif', true)
            ->orderBy('urutan')
            ->get()
            ->filter(function ($s) use ($dominan) {
                $tampil = $s->tampil_untuk ? json_decode($s->tampil_untuk, true) : null;

                // kosong = tampil untuk semua subskala
                return $tampil === null || array_intersect($dominan, $tampil) !== [];
            })
            ->map(fn ($s) => [
                'id_soal'          => (int) $s->id_soal,
                'urutan'           => (int) $s->urutan,
                'pertanyaan'       => $s->pertanyaan,
                'tipe_jawaban'     => $s->tipe_jawaban,
                'label_skala_min'  => $s->label_skala_min,
                'label_skala_maks' => $s->label_skala_maks,
                'opsi'             => $s->opsi ? json_decode($s->opsi, true) : null,
                'batas_karakter'   => $s->batas_karakter !== null ? (int) $s->batas_karakter : null,
                'wajib_isi'        => (bool) $s->wajib_isi,
            ])
            ->values()
            ->all();
    }

    /**
     * Petakan nomor butir (urutan 1..21) ke id_soal, sekaligus memastikan data soal DASS-21 valid:
     * tepat 21 soal aktif, urutan 1..21 tanpa duplikat, dan kategori cocok dengan kunci di config.
     *
     * @return array<int,int> urutan => id_soal
     * @throws RuntimeException jika data soal rusak (bukan kesalahan pengguna)
     */
    private function petaSoalDass(): array
    {
        $baris = DB::table('soal')
            ->where('jenis', 'dass')->where('aktif', true)
            ->orderBy('urutan')
            ->get(['id_soal', 'urutan', 'kategori']);

        if ($baris->count() !== 21) {
            throw new RuntimeException('Soal DASS-21 aktif harus tepat 21 (ditemukan ' . $baris->count() . ').');
        }

        $kategoriSeharusnya = [];
        foreach (config('assesmen.kunci') as $sub => $butir) {
            foreach ($butir as $no) {
                $kategoriSeharusnya[$no] = $sub;
            }
        }

        $peta = [];
        foreach ($baris as $b) {
            $no = (int) $b->urutan;
            if (!isset($kategoriSeharusnya[$no]) || isset($peta[$no])) {
                throw new RuntimeException("Urutan soal DASS-21 tidak valid atau dobel: $no.");
            }
            if ($b->kategori !== $kategoriSeharusnya[$no]) {
                throw new RuntimeException("Kategori soal urutan $no tidak sesuai kunci DASS-21.");
            }
            $peta[$no] = (int) $b->id_soal;
        }

        return $peta;
    }
}
