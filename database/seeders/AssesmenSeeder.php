<?php

namespace Database\Seeders;

use App\Services\AssesmenScoring;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/*
 * PENGGANTI isi database/seeders/AssesmenSeeder.php yang lama.
 *
 * Perubahan dari versi lama:
 * - Skor dihitung lewat App\Services\AssesmenScoring (jumlah x 2, kategori resmi DASS-21),
 *   bukan rumus sementara. Data contoh dashboard jadi selalu konsisten dengan rumus.
 * - Mengisi kolom baru: uuid, kategori_depresi/cemas/stres, dominan, penyebab_diisi_at.
 * - kategori_penyebab memakai tugas_akhir / magang / lainnya (sesuai rancangan soal penyebab).
 * - Ada 3 hasil anonim (id_user kosong) untuk menguji view, dashboard, dan persen mode anonim.
 * - Memakai DB::table, jadi tidak bergantung pada $fillable model HasilAssesmen / DetailJawaban.
 *
 * Syarat urutan di DatabaseSeeder: PenggunaSeeder dan SoalSeeder (versi baru) sudah jalan.
 * Belum mengisi detail_penyebab (jawaban soal penyebab per soal); itu menyusul bersama
 * endpoint penyebab.
 */
class AssesmenSeeder extends Seeder
{
    /** Peluang nilai jawaban 0,1,2,3 menurut profil responden (dalam bobot, bukan persen). */
    private const BOBOT_PROFIL = [
        'rendah' => [55, 30, 10, 5],
        'sedang' => [25, 35, 25, 15],
        'tinggi' => [8, 22, 35, 35],
    ];

    private const PENYEBAB = ['tugas_akhir', 'magang', 'lainnya'];

    public function run(): void
    {
        mt_srand(42); // hasil acak selalu sama, jadi seluruh tim punya data identik

        $scoring = app(AssesmenScoring::class);

        // nomor butir (urutan 1..21) => id_soal, hanya soal DASS yang aktif
        $soalDass = DB::table('soal')
            ->where('jenis', 'dass')->where('aktif', true)
            ->orderBy('urutan')->pluck('id_soal', 'urutan')->all();

        if (count($soalDass) !== 21) {
            throw new RuntimeException(
                'Soal DASS aktif harus 21 (ditemukan ' . count($soalDass) . '). Pastikan SoalSeeder versi baru sudah jalan.'
            );
        }

        $idUsers = DB::table('pengguna')->where('role', 'user')->orderBy('id_user')->pluck('id_user')->all();
        $profil  = array_keys(self::BOBOT_PROFIL);

        // rencana: [id_user atau null (anonim), berapa hari lalu, profil]
        $rencana = [];
        foreach ($idUsers as $i => $idUser) {
            $rencana[] = [$idUser, 45, $profil[$i % 3]];
            $rencana[] = [$idUser, 7 + ($i % 10), $profil[($i + 1) % 3]];
        }
        $rencana[] = [null, 25, 'rendah']; // anonim
        $rencana[] = [null, 10, 'tinggi']; // anonim
        $rencana[] = [null, 3, 'sedang'];  // anonim

        foreach ($rencana as $n => [$idUser, $hariLalu, $namaProfil]) {
            // nomor butir => nilai 0..3
            $jawaban = [];
            for ($no = 1; $no <= 21; $no++) {
                $jawaban[$no] = $this->acakNilai(self::BOBOT_PROFIL[$namaProfil]);
            }

            $hasil     = $scoring->hitung($jawaban);
            $sub       = $hasil['subskala'];
            $adaDominan = $hasil['dominan'] !== [];
            $tanggal   = now()->subDays($hariLalu);

            $idSesi = DB::table('hasil_assesmen')->insertGetId([
                'id_user'           => $idUser,
                'tanggal'           => $tanggal,
                'kategori_hasil'    => $hasil['kategori_hasil'],
                // soal penyebab hanya diisi jika ada subskala dominan
                'kategori_penyebab' => $adaDominan ? self::PENYEBAB[$n % count(self::PENYEBAB)] : null,
                'skor_stress'       => $sub['stres']['skor'],
                'skor_depresi'      => $sub['depresi']['skor'],
                'skor_cemas'        => $sub['cemas']['skor'],
                'catatan_penyebab'  => null,
                'uuid'              => (string) Str::uuid(),
                'token_hash'        => null, // contoh anonim: token sudah tidak berlaku
                'token_kadaluarsa'  => null,
                'penyebab_diisi_at' => $adaDominan ? $tanggal : null,
                'kategori_depresi'  => $sub['depresi']['kode'],
                'kategori_cemas'    => $sub['cemas']['kode'],
                'kategori_stres'    => $sub['stres']['kode'],
                'dominan'           => $adaDominan ? implode(',', $hasil['dominan']) : null,
            ], 'id_sesi');

            $baris = [];
            foreach ($jawaban as $no => $nilai) {
                $baris[] = [
                    'id_sesi'      => $idSesi,
                    'id_soal'      => $soalDass[$no],
                    'jawaban_skor' => $nilai, // nilai mentah 0..3 per butir
                ];
            }
            DB::table('detail_jawaban')->insert($baris);
        }
    }

    /** Pilih nilai 0..3 menurut bobot, memakai mt_rand agar hasilnya deterministik. */
    private function acakNilai(array $bobot): int
    {
        $sisa = mt_rand(1, array_sum($bobot));
        foreach ($bobot as $nilai => $b) {
            $sisa -= $b;
            if ($sisa <= 0) {
                return $nilai;
            }
        }

        return 3;
    }
}
