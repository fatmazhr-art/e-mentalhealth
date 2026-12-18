<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/*
 * PENGGANTI isi database/seeders/SoalSeeder.php yang lama (9 soal contoh SEMENTARA).
 * Nama class dan file sengaja tetap SoalSeeder, jadi DatabaseSeeder tidak perlu diubah.
 *
 * Mengisi 21 soal DASS-21 + 20 soal penyebab (12 skala 1-5, 8 pilihan ganda).
 * Syarat: PenggunaSeeder sudah jalan (butuh akun admin) dan tiga migration baru sudah dijalankan
 * (kolom urutan, aktif, tipe_jawaban, dst.).
 *
 * Teks DASS di bawah hanyalah CONTOH terjemahan. Ganti dengan versi Indonesia yang
 * sudah divalidasi (misalnya Ifdil dkk., 2022) sebelum dipakai di aplikasi final.
 * Teks soal penyebab adalah draf rancangan, bukan instrumen tervalidasi.
 */
class SoalSeeder extends Seeder
{
    public function run(): void
    {
        $idAdmin = DB::table('pengguna')->where('role', 'admin')->orderBy('id_user')->value('id_user');
        if (!$idAdmin) {
            throw new RuntimeException('Akun admin belum ada. Jalankan seeder pengguna sebelum SoalSeeder.');
        }

        // Pada migrate:fresh tabel masih kosong, jadi baris ini tidak melakukan apa-apa.
        // Berguna jika db:seed dijalankan ulang di database yang masih berisi 9 soal sementara
        // (urutan 0). Catatan: menghapus soal ikut menghapus detail_jawaban yang merujuknya.
        DB::table('soal')->where('urutan', 0)->delete();

        $this->soalDass($idAdmin);
        $this->soalPenyebabSkala($idAdmin);
        $this->soalPenyebabPilihanGanda($idAdmin);
    }

    private function soalDass(int $idAdmin): void
    {
        // urutan => teks (contoh terjemahan; subskala diambil dari config agar selalu konsisten)
        $teks = [
            1  => 'Saya merasa sulit untuk beristirahat',
            2  => 'Saya merasa bibir saya sering kering',
            3  => 'Saya sama sekali tidak dapat merasakan perasaan positif',
            4  => 'Saya mengalami kesulitan bernapas (misalnya terengah-engah tanpa aktivitas fisik)',
            5  => 'Saya merasa sulit untuk meningkatkan inisiatif dalam melakukan sesuatu',
            6  => 'Saya cenderung bereaksi berlebihan terhadap suatu situasi',
            7  => 'Saya merasa gemetar (misalnya pada tangan)',
            8  => 'Saya merasa telah menghabiskan banyak energi untuk merasa cemas',
            9  => 'Saya khawatir dengan situasi di mana saya mungkin panik dan mempermalukan diri sendiri',
            10 => 'Saya merasa tidak ada hal yang dapat diharapkan di masa depan',
            11 => 'Saya merasa gelisah',
            12 => 'Saya merasa sulit untuk bersantai',
            13 => 'Saya merasa sedih dan tertekan',
            14 => 'Saya tidak dapat memaklumi hal apa pun yang menghalangi saya menyelesaikan hal yang sedang saya lakukan',
            15 => 'Saya merasa hampir panik',
            16 => 'Saya tidak bisa antusias terhadap apa pun',
            17 => 'Saya merasa diri saya tidak berharga sebagai manusia',
            18 => 'Saya merasa bahwa saya mudah tersinggung',
            19 => 'Saya menyadari kerja jantung saya (detak lebih cepat atau melemah) padahal tidak melakukan aktivitas fisik',
            20 => 'Saya merasa takut tanpa alasan yang jelas',
            21 => 'Saya merasa bahwa hidup tidak berarti',
        ];

        $subskala = [];
        foreach (config('assesmen.kunci') as $sub => $butir) {
            foreach ($butir as $no) {
                $subskala[$no] = $sub;
            }
        }

        foreach ($teks as $no => $pertanyaan) {
            DB::table('soal')->updateOrInsert(
                ['jenis' => 'dass', 'urutan' => $no],
                [
                    'id_user'    => $idAdmin,
                    'pertanyaan' => $pertanyaan,
                    'kategori'   => $subskala[$no],
                    'bobot'      => 1, // rumus DASS-21 tidak memakai bobot
                    'aktif'      => true,
                ]
            );
        }
    }

    private function soalPenyebabSkala(int $idAdmin): void
    {
        // [kategori penyebab, teks]; urutan 1..12 dalam jenis penyebab.
        // Tiap soal berupa pertanyaan lengkap (tanpa bergantung pada kalimat pengantar), sesuai skala
        // 'Tidak sama sekali' sampai 'Sangat besar'.
        $soal = [
            ['tugas_akhir', 'Seberapa besar beban yang kamu rasakan dari menentukan topik dan judul tugas akhir?'],
            ['tugas_akhir', 'Seberapa besar beban yang kamu rasakan dari progres tugas akhir yang terasa lambat?'],
            ['tugas_akhir', 'Seberapa besar beban yang kamu rasakan dari komunikasi dan bimbingan dengan dosen pembimbing?'],
            ['tugas_akhir', 'Seberapa besar beban yang kamu rasakan dari tenggat waktu dan jadwal sidang?'],
            ['magang', 'Seberapa besar beban yang kamu rasakan dari beban tugas dan jam kerja magang?'],
            ['magang', 'Seberapa besar beban yang kamu rasakan dari menyesuaikan diri dengan lingkungan dan rekan kerja magang?'],
            ['magang', 'Seberapa besar beban yang kamu rasakan dari merasa belum cukup mampu menghadapi pekerjaan magang?'],
            ['magang', 'Seberapa besar beban yang kamu rasakan dari tuntutan atau penilaian pembimbing lapangan?'],
            ['lainnya', 'Seberapa besar beban yang kamu rasakan dari biaya kuliah, magang, dan kebutuhan sehari-hari?'],
            ['lainnya', 'Seberapa besar beban yang kamu rasakan dari masalah dengan keluarga, teman, atau pasangan?'],
            ['lainnya', 'Seberapa besar beban yang kamu rasakan dari kondisi kesehatan atau kurang istirahat?'],
            ['lainnya', 'Seberapa besar beban yang kamu rasakan dari kekhawatiran tentang pekerjaan dan masa depan setelah lulus?'],
        ];

        foreach ($soal as $i => [$kategoriPenyebab, $pertanyaan]) {
            DB::table('soal')->updateOrInsert(
                ['jenis' => 'penyebab', 'urutan' => $i + 1],
                [
                    'id_user'           => $idAdmin,
                    'pertanyaan'        => $pertanyaan,
                    'kategori'          => null, // soal penyebab tidak punya subskala DASS
                    'bobot'             => 1,
                    'aktif'             => true,
                    'tipe_jawaban'      => 'skala',
                    'kategori_penyebab' => $kategoriPenyebab,
                    'label_skala_min'   => 'Tidak sama sekali',
                    'label_skala_maks'  => 'Sangat besar',
                    'opsi'              => null,
                    'batas_karakter'    => null,
                    'wajib_isi'         => false,
                    // default: tampil untuk ketiga subskala (belum ada dasar untuk membedakan)
                    'tampil_untuk'      => $this->json(['depresi', 'cemas', 'stres']),
                ]
            );
        }
    }

    private function soalPenyebabPilihanGanda(int $idAdmin): void
    {
        $soal = [
            [
                'Dari semua hal tadi, mana yang paling membebani kamu saat ini?',
                [
                    ['kode' => 'tugas_akhir', 'label' => 'Tugas Akhir'],
                    ['kode' => 'magang', 'label' => 'Magang'],
                    [
                        'kode' => 'lainnya', 'label' => 'Lainnya', 'isian' => true,
                        'sub_kategori' => [
                            ['kode' => 'keluarga', 'label' => 'Keluarga'],
                            ['kode' => 'keuangan', 'label' => 'Keuangan'],
                            ['kode' => 'hubungan', 'label' => 'Hubungan'],
                            ['kode' => 'kesehatan', 'label' => 'Kesehatan'],
                            ['kode' => 'akademik', 'label' => 'Akademik'],
                            ['kode' => 'masa_depan_karier', 'label' => 'Masa depan dan karier'],
                        ],
                    ],
                ],
                200, // batas karakter isian singkat
            ],
            ['Saat ini kamu sedang berada di tahap apa?', $this->opsi([
                'hanya_tugas_akhir' => 'Hanya mengerjakan tugas akhir',
                'hanya_magang'      => 'Hanya menjalani magang',
                'keduanya'          => 'Keduanya bersamaan',
                'salah_satu_selesai' => 'Salah satunya sudah selesai',
            ]), null],
            ['Sejak kapan hal ini mulai terasa membebani?', $this->opsi([
                'kurang_1_minggu'  => 'Kurang dari 1 minggu',
                'satu_empat_minggu' => '1 sampai 4 minggu',
                'lebih_1_bulan'    => 'Lebih dari 1 bulan',
            ]), null],
            ['Seberapa sering hal ini mengganggu aktivitas sehari-hari?', $this->opsi([
                'tidak_pernah'  => 'Tidak pernah',
                'kadang_kadang' => 'Kadang-kadang',
                'sering'        => 'Sering',
                'hampir_selalu' => 'Hampir selalu',
            ]), null],
            ['Apa yang biasanya kamu lakukan saat merasa terbebani?', $this->opsi([
                'bercerita'         => 'Bercerita ke orang lain',
                'istirahat_hobi'    => 'Istirahat atau melakukan hobi',
                'memendam'          => 'Memendam sendiri',
                'menunda_menghindari' => 'Menunda atau menghindari',
                'lainnya'           => 'Lainnya',
            ]), null],
            ['Apakah ada orang yang bisa kamu mintai tolong saat kesulitan?', $this->opsi([
                'ada'       => 'Ada',
                'sedikit'   => 'Sedikit',
                'tidak_ada' => 'Tidak ada',
            ]), null],
            ['Apakah kamu sudah menceritakan hal ini ke seseorang?', $this->opsi([
                'belum'           => 'Belum',
                'teman_keluarga'  => 'Sudah, ke teman atau keluarga',
                'dosen_konselor'  => 'Sudah, ke dosen atau konselor',
            ]), null],
            ['Apakah kamu ingin dihubungkan dengan konselor?', $this->opsi([
                'ya_secepatnya' => 'Ya, secepatnya',
                'mungkin_nanti' => 'Mungkin nanti',
                'tidak_dulu'    => 'Tidak dulu',
            ]), null],
        ];

        foreach ($soal as $i => [$pertanyaan, $opsi, $batasKarakter]) {
            DB::table('soal')->updateOrInsert(
                ['jenis' => 'penyebab', 'urutan' => 13 + $i], // 13..20, setelah 12 soal skala
                [
                    'id_user'           => $idAdmin,
                    'pertanyaan'        => $pertanyaan,
                    'kategori'          => null,
                    'bobot'             => 1,
                    'aktif'             => true,
                    'tipe_jawaban'      => 'pilihan_ganda',
                    'kategori_penyebab' => null,
                    'label_skala_min'   => null,
                    'label_skala_maks'  => null,
                    'opsi'              => $this->json($opsi),
                    'batas_karakter'    => $batasKarakter,
                    'wajib_isi'         => false,
                    'tampil_untuk'      => $this->json(['depresi', 'cemas', 'stres']),
                ]
            );
        }
    }

    /** ['kode' => 'Label', ...] menjadi [['kode' => ..., 'label' => ...], ...] */
    private function opsi(array $pasangan): array
    {
        $hasil = [];
        foreach ($pasangan as $kode => $label) {
            $hasil[] = ['kode' => $kode, 'label' => $label];
        }

        return $hasil;
    }

    private function json(array $nilai): string
    {
        return json_encode($nilai, JSON_UNESCAPED_UNICODE);
    }
}
