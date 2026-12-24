<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Data untuk halaman admin Asesmen (menggantikan App\Support\AssessmentDummy).
 * Bentuk array yang dikembalikan sengaja SAMA dengan yang dulu dipakai view Blade,
 * jadi view tidak perlu diubah.
 *
 * Riwayat dibaca lewat view_hasil_assesmen_ringkas (tanpa nama asli, tanpa token),
 * sesuai aturan privasi di README.
 */
class AssesmenAdminService
{
    /** Nama subskala di halaman admin (mengikuti desain Figma). */
    private const SKALA_ADMIN = ['depresi' => 'Depresi', 'cemas' => 'Kecemasan', 'stres' => 'Stress'];

    /**
     * Warna badge skala di tabel soal DASS-21, mengikuti tampilan awal (Figma):
     * Depresi biru tua, Kecemasan abu-abu, Stress merah.
     * Nilai hex ini perkiraan dari screenshot; salin yang persis dari 'skala_bg'
     * di App\Support\AssessmentDummy jika berbeda.
     */
    private const WARNA_SKALA = ['depresi' => '#0D2A4D', 'cemas' => '#777777', 'stres' => '#D50000'];

    /** Jumlah pengisian asesmen (setiap pengisian dihitung satu, termasuk yang anonim). */
    public function totalRespondenFormatted(): string
    {
        return number_format(DB::table('hasil_assesmen')->count(), 0, ',', '.');
    }

    /** Riwayat terbaru lebih dulu. Dibatasi agar halaman tidak berat (belum ada paginasi). */
    public function riwayat(int $batas = 200): array
    {
        return DB::table('view_hasil_assesmen_ringkas')
            ->orderByDesc('tanggal')
            ->orderByDesc('id_sesi')
            ->limit($batas)
            ->get()
            ->map(fn ($r) => $this->barisRiwayat($r))
            ->all();
    }

    /** 21 soal DASS (semua, termasuk yang nonaktif) untuk tab Konfigurasi Soal. */
    public function soalDass(): array
    {
        return DB::table('soal')
            ->where('jenis', 'dass')
            ->orderBy('urutan')
            ->get()
            ->map(fn ($s) => [
                'id_soal'    => (int) $s->id_soal,
                'no'         => (int) $s->urutan,
                'pertanyaan' => $s->pertanyaan,
                'skala'      => self::SKALA_ADMIN[$s->kategori] ?? '-',
                'skala_bg'   => self::WARNA_SKALA[$s->kategori] ?? '#999999',
                'status'     => $s->aktif ? 'Aktif' : 'Nonaktif',
            ])
            ->all();
    }

    /** Soal penyebab untuk tab Konfigurasi Soal. */
    public function soalPenyebab(): array
    {
        return DB::table('soal')
            ->where('jenis', 'penyebab')
            ->orderBy('urutan')
            ->get()
            ->map(function ($s) {
                if ($s->tipe_jawaban === 'skala') {
                    $opsi = ['Skala 1 - 5'];
                } else {
                    $daftar = $s->opsi ? json_decode($s->opsi, true) : [];
                    $opsi = array_map(fn ($o) => $o['label'] ?? '', $daftar ?: []);
                }

                return [
                    'id_soal'      => (int) $s->id_soal,
                    'no'           => (int) $s->urutan,
                    'pertanyaan'   => $s->pertanyaan,
                    'opsi_jawaban' => $opsi,
                    'tampil_untuk' => $this->teksTampilUntuk($s->tampil_untuk),
                    'status'       => $s->aktif ? 'Aktif' : 'Nonaktif',
                ];
            })
            ->all();
    }

    private function barisRiwayat(object $r): array
    {
        return [
            'id'              => str_pad((string) $r->id_sesi, 3, '0', STR_PAD_LEFT),
            'nama'            => $r->nama_anonim,       // alias, bukan nama asli
            'prodi'           => $r->prodi ?: '-',       // hasil anonim tidak punya prodi
            'depresi'         => (int) $r->skor_depresi, // skor akhir (sudah dikali 2)
            'kecemasan'       => (int) $r->skor_cemas,
            'stres'           => (int) $r->skor_stress,
            'badge_depresi'   => $this->badge($r->kategori_depresi),
            'badge_kecemasan' => $this->badge($r->kategori_cemas),
            'badge_stres'     => $this->badge($r->kategori_stres),
            'status'          => $this->statusHasil($r),
        ];
    }

    /** Badge kategori: warna dari config, label huruf kecil seperti di Figma. */
    private function badge(?string $kode): array
    {
        $idx = $kode === null ? false : array_search($kode, config('assesmen.kode_kategori'), true);

        if ($idx === false) {
            return ['bg' => '#D9D9DB', 'text' => '#333333', 'label' => '-'];
        }

        $warna = config('assesmen.warna_kategori')[$kode];

        return [
            'bg'    => $warna['bg'],
            'text'  => $warna['text'],
            'label' => mb_strtolower(config('assesmen.label')[$idx]),
        ];
    }

    /**
     * Hasil final yang ringkas untuk pill STATUS (muat dalam 1 sampai 2 baris):
     * - satu subskala dominan  : "Depresi - Berat"
     * - dua subskala seri      : "Depresi & Kecemasan - Berat"
     * - ketiganya seri         : "Semua skala - Sangat berat"
     * - semua Normal           : "Normal"
     */
    private function statusHasil(object $r): string
    {
        $dominan = $r->dominan ? explode(',', $r->dominan) : [];
        if ($dominan === []) {
            return 'Normal';
        }

        $subskala = count($dominan) === count(self::SKALA_ADMIN)
            ? 'Semua skala'
            : implode(' & ', array_map(fn ($k) => self::SKALA_ADMIN[$k] ?? $k, $dominan));

        $idx = array_search($r->kategori_hasil, config('assesmen.kode_kategori'), true);

        return $idx === false ? $subskala : $subskala . ' - ' . config('assesmen.label')[$idx];
    }

    /** JSON ['depresi','cemas','stres'] menjadi teks untuk kolom TAMPIL UNTUK. */
    private function teksTampilUntuk(?string $json): string
    {
        $daftar = $json ? json_decode($json, true) : null;

        if ($daftar === null || count($daftar) === count(self::SKALA_ADMIN)) {
            return 'Semua skala';
        }
        if ($daftar === []) {
            return '-';
        }

        return implode(', ', array_map(fn ($k) => self::SKALA_ADMIN[$k] ?? $k, $daftar));
    }
}
