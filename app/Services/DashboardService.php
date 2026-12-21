<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Semua angka dashboard admin dihitung dari database (tidak ada angka tetap).
 * Jika data kosong, hasilnya 0 atau "belum ada data", bukan angka palsu.
 *
 * Lingkup: mahasiswa Jurusan Teknik Informatika, dipecah per prodi (config('assesmen.dashboard')).
 * Hasil anonim (id_user kosong) tidak punya prodi: ikut dihitung di angka keseluruhan,
 * tetapi tidak masuk hitungan per prodi.
 *
 * Definisi:
 * - Kasus terindikasi : hasil dengan subskala dominan (minimal satu subskala bukan Normal).
 * - Kasus berat       : hasil dengan kategori_hasil berat atau sangat_berat
 *                       (sama dengan "minimal satu subskala Berat atau Sangat berat").
 * - Persen distribusi : dibulatkan dengan metode sisa terbesar, sehingga selalu berjumlah 100.
 */
class DashboardService
{
    /** Subskala di database => slug URL dan label tampilan. */
    private const SUBSKALA = [
        'depresi' => ['slug' => 'depresi', 'label' => 'Depresi'],
        'cemas'   => ['slug' => 'kecemasan', 'label' => 'Kecemasan'],
        'stres'   => ['slug' => 'stress', 'label' => 'Stress'],
    ];

    private const NAMA_HARI = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];

    // ------------------------------------------------------------------ prodi

    /** @return array<string,array> slug => data prodi (alias sudah huruf kecil) */
    public function daftarProdi(): array
    {
        $hasil = [];
        foreach (config('assesmen.dashboard.prodi') as $slug => $p) {
            $p['slug']    = $slug;
            $p['alias']   = array_map('mb_strtolower', $p['alias']);
            $p['lengkap'] = $p['lengkap'] ?? $p['nama'];
            $hasil[$slug] = $p;
        }

        return $hasil;
    }

    public function prodiDariSlug(string $slug): ?array
    {
        return $this->daftarProdi()[$slug] ?? null;
    }

    // ---------------------------------------------------------------- halaman

    /** Data halaman utama dashboard. */
    public function ringkasan(): array
    {
        $dasar    = $this->dasar();
        $skrining = (clone $dasar)->count();
        $anonim   = (clone $dasar)->whereNull('h.id_user')->count();

        return [
            'jurusan'       => config('assesmen.dashboard.jurusan'),
            'totalPengguna' => $this->hitungPengguna(null),
            'totalSkrining' => $skrining,
            'jumlahAnonim'  => $anonim,
            'persenAnonim'  => $skrining > 0 ? (int) round($anonim / $skrining * 100) : 0,
            'labelRataRata' => $this->labelRataRata(),
            'distribusi'    => $this->distribusi(),
            'tabelProdi'    => $this->tabelProdi(),
        ];
    }

    /** Data halaman detail satu prodi. */
    public function detailProdi(array $prodi): array
    {
        $q        = $this->dasar($prodi);
        $skrining = (clone $q)->count();
        $berat    = $this->hitungKasusBerat($q);

        return [
            'prodi'       => $prodi,
            'pengguna'    => $this->hitungPengguna($prodi),
            'skrining'    => $skrining,
            'kasusBerat'  => $berat,
            'persenBerat' => $skrining > 0 ? round($berat / $skrining * 100, 1) : 0.0,
            'tren'        => $this->tren($prodi),
            'distribusi'  => $this->distribusi($prodi),
            'penyebab'    => $this->penyebabUtama($q),
        ];
    }

    public function kategoriValid(string $slug): bool
    {
        return $this->subDariSlug($slug) !== null;
    }

    /** Data halaman detail satu subskala (Depresi, Kecemasan, atau Stress) untuk satu periode. */
    public function detailKategori(string $slug, string $periode): array
    {
        $sub  = $this->subDariSlug($slug);
        $info = self::SUBSKALA[$sub];

        // periode dihitung per hari kalender, hari ini ikut dihitung
        $hari = $periode === '7 Hari' ? 7 : 28;
        $dari = now()->startOfDay()->subDays($hari - 1);

        $distribusi = $this->distribusiSub($sub, null, $dari);

        // tren persen Berat + Sangat berat: 7 titik harian (7 Hari) atau 4 titik mingguan (1 bulan)
        $baris = $this->dasar()->where('h.tanggal', '>=', $dari)->get(['h.tanggal', "h.kategori_$sub as kat"]);

        $jumlahTitik = $hari === 7 ? 7 : 4;
        $lebar       = $hari === 7 ? 1 : 7; // hari per titik
        $tren        = [];
        for ($i = 0; $i < $jumlahTitik; $i++) {
            $awal  = $dari->copy()->addDays($lebar * $i);
            $akhir = $awal->copy()->addDays($lebar);

            $total = 0;
            $berat = 0;
            foreach ($baris as $r) {
                $t = Carbon::parse($r->tanggal);
                if ($t >= $awal && $t < $akhir) {
                    $total++;
                    if (in_array($r->kat, ['berat', 'sangat_berat'], true)) {
                        $berat++;
                    }
                }
            }

            $tren[] = [
                'label'  => $hari === 7 ? self::NAMA_HARI[$awal->dayOfWeekIso] : 'Minggu ' . ($i + 1),
                'persen' => $total > 0 ? (int) round($berat / $total * 100) : 0,
                'total'  => $total,
            ];
        }

        // penyebab utama di antara yang terindikasi pada subskala ini
        $terindikasi = $this->dasar()->where('h.tanggal', '>=', $dari)->where("h.kategori_$sub", '!=', 'normal');

        return [
            'kategori'     => $info['label'],
            'kategoriSlug' => $slug,
            'periode'      => $periode,
            'distribusi'   => $distribusi,
            'rentang'      => $this->rentangSkor($sub),
            'tren'         => $tren,
            'maksTren'     => max(array_column($tren, 'persen')),
            'penyebab'     => $this->penyebabUtama($terindikasi),
        ];
    }

    // ---------------------------------------------------------- bagian-bagian

    /** Distribusi lima tingkat untuk ketiga subskala. */
    private function distribusi(?array $prodi = null): array
    {
        $daftar = [];
        foreach (array_keys(self::SUBSKALA) as $sub) {
            $daftar[] = $this->distribusiSub($sub, $prodi, null);
        }

        return $daftar;
    }

    private function distribusiSub(string $sub, ?array $prodi, ?Carbon $dari): array
    {
        $q = $this->dasar($prodi);
        if ($dari !== null) {
            $q->where('h.tanggal', '>=', $dari);
        }

        $hitung = $q->selectRaw("h.kategori_$sub as kat, COUNT(*) as n")->groupBy('kat')->pluck('n', 'kat')->all();

        $jumlah = [];
        foreach (config('assesmen.kode_kategori') as $kode) {
            $jumlah[$kode] = (int) ($hitung[$kode] ?? 0);
        }

        return [
            'sub'    => $sub,
            'slug'   => self::SUBSKALA[$sub]['slug'],
            'label'  => self::SUBSKALA[$sub]['label'],
            'total'  => array_sum($jumlah),
            'jumlah' => $jumlah,
            'persen' => self::persenBulat($jumlah),
        ];
    }

    /** Tabel prodi: kasus berat, tren, dan status. */
    private function tabelProdi(): array
    {
        $baris = [];
        foreach ($this->daftarProdi() as $slug => $prodi) {
            $q        = $this->dasar($prodi);
            $skrining = (clone $q)->count();
            $berat    = $this->hitungKasusBerat($q);
            $persen   = $skrining > 0 ? round($berat / $skrining * 100, 1) : 0.0;

            $baris[] = [
                'slug'         => $slug,
                'nama'         => $prodi['nama'],
                'skrining'     => $skrining,
                'kasus_berat'  => $berat,
                'persen_berat' => $persen,
                'tren'         => $this->tren($prodi),
                'status'       => $this->status($skrining, $persen),
            ];
        }

        return $baris;
    }

    /**
     * Tren: jumlah kasus terindikasi N hari terakhir dibanding N hari sebelumnya,
     * dengan penyebab utama terbanyak pada N hari terakhir.
     *
     * @return array{nilai:string, penyebab:?string, arah:string} arah: naik | turun | netral
     */
    private function tren(?array $prodi): array
    {
        $hari      = (int) config('assesmen.dashboard.periode_tren_hari', 30);
        $ambang    = (int) config('assesmen.dashboard.ambang_tren_persen', 10);
        $mulaiIni  = now()->subDays($hari);
        $mulaiLalu = now()->subDays($hari * 2);

        $terindikasi = fn () => $this->dasar($prodi)->whereNotNull('h.dominan');

        $ini  = $terindikasi()->where('h.tanggal', '>=', $mulaiIni)->count();
        $lalu = $terindikasi()->where('h.tanggal', '>=', $mulaiLalu)->where('h.tanggal', '<', $mulaiIni)->count();

        $top = $terindikasi()
            ->where('h.tanggal', '>=', $mulaiIni)
            ->whereNotNull('h.kategori_penyebab')
            ->selectRaw('h.kategori_penyebab as kode, COUNT(*) as n')
            ->groupBy('kode')->orderByDesc('n')->orderBy('kode')
            ->first();
        $penyebab = $top ? $this->labelPenyebab($top->kode) : null;

        if ($ini === 0 && $lalu === 0) {
            return ['nilai' => '-', 'penyebab' => null, 'arah' => 'netral'];
        }
        if ($lalu === 0) {
            return ['nilai' => 'Baru', 'penyebab' => $penyebab, 'arah' => 'naik'];
        }

        $persen = (int) round(($ini - $lalu) / $lalu * 100);
        if (abs($persen) < $ambang) {
            return ['nilai' => 'Stabil', 'penyebab' => null, 'arah' => 'netral'];
        }

        return [
            'nilai'    => ($persen > 0 ? '+' : '') . $persen . '%',
            'penyebab' => $penyebab,
            'arah'     => $persen > 0 ? 'naik' : 'turun',
        ];
    }

    /** SEMENTARA (belum ada aturan dosen): status prodi dari persen kasus berat. Tanpa data = tidak ada status. */
    private function status(int $skrining, float $persen): ?array
    {
        if ($skrining === 0) {
            return null;
        }

        $ambang = config('assesmen.dashboard.ambang_status');
        if ($persen >= $ambang['perhatian']) {
            return ['teks' => 'Perhatian Khusus', 'kelas' => 'perhatian'];
        }
        if ($persen >= $ambang['waspada']) {
            return ['teks' => 'Waspada', 'kelas' => 'waspada'];
        }

        return ['teks' => 'Terkendali', 'kelas' => 'terkendali'];
    }

    /** Persentase penyebab utama (kategori_penyebab) di antara hasil yang sudah mengisi soal penyebab. */
    private function penyebabUtama(Builder $q): array
    {
        $baris = (clone $q)
            ->whereNotNull('h.kategori_penyebab')
            ->selectRaw('h.kategori_penyebab as kode, COUNT(*) as n')
            ->groupBy('kode')
            ->pluck('n', 'kode')
            ->all();

        arsort($baris);
        $persen = self::persenBulat($baris);

        $daftar = [];
        foreach ($baris as $kode => $n) {
            $daftar[] = [
                'kode'   => $kode,
                'label'  => $this->labelPenyebab($kode),
                'jumlah' => (int) $n,
                'persen' => $persen[$kode],
            ];
        }

        return ['total' => array_sum($baris), 'daftar' => $daftar];
    }

    /** Label kartu "Rata - rata": subskala dengan kategori rata-rata tertinggi. */
    private function labelRataRata(): string
    {
        $r = $this->dasar()
            ->selectRaw('AVG(h.skor_depresi) as depresi, AVG(h.skor_cemas) as cemas, AVG(h.skor_stress) as stres')
            ->first();

        if ($r === null || $r->depresi === null) {
            return 'Rata - rata: belum ada data';
        }

        $terbaik = null;
        foreach (self::SUBSKALA as $sub => $info) {
            $rata  = (float) $r->{$sub};
            $idx   = $this->idxKategori($sub, $rata);
            $nilai = $idx * 100 + $rata;

            if ($terbaik === null || $nilai > $terbaik['nilai']) {
                $terbaik = ['nilai' => $nilai, 'label' => $info['label'], 'idx' => $idx];
            }
        }

        return 'Rata - rata: ' . $terbaik['label'] . ' ' . config('assesmen.label')[$terbaik['idx']];
    }

    // --------------------------------------------------------------- pembantu

    /** hasil_assesmen (h) + pengguna (p); anonim tetap ikut (LEFT JOIN). Opsional: batasi ke satu prodi. */
    private function dasar(?array $prodi = null): Builder
    {
        $q = DB::table('hasil_assesmen as h')->leftJoin('pengguna as p', 'p.id_user', '=', 'h.id_user');

        if ($prodi !== null) {
            $q->whereIn(DB::raw('LOWER(p.prodi)'), $prodi['alias']);
        }

        return $q;
    }

    private function hitungKasusBerat(Builder $q): int
    {
        return (clone $q)->whereIn('h.kategori_hasil', ['berat', 'sangat_berat'])->count();
    }

    /** Jumlah mahasiswa terdaftar (role user) pada satu prodi, atau seluruh prodi dashboard jika null. */
    private function hitungPengguna(?array $prodi): int
    {
        $alias = $prodi !== null
            ? $prodi['alias']
            : array_merge(...array_column($this->daftarProdi(), 'alias'));

        return DB::table('pengguna')
            ->where('role', 'user')
            ->whereIn(DB::raw('LOWER(prodi)'), $alias)
            ->count();
    }

    private function subDariSlug(string $slug): ?string
    {
        foreach (self::SUBSKALA as $sub => $info) {
            if ($info['slug'] === $slug) {
                return $sub;
            }
        }

        return null;
    }

    private function idxKategori(string $sub, float $skor): int
    {
        $batas = config("assesmen.batas.$sub");
        foreach ($batas as $i => $b) {
            if ($skor <= $b) {
                return $i;
            }
        }

        return count($batas);
    }

    /** Rentang skor tiap kategori, mis. ['normal' => '0 - 9', ..., 'sangat_berat' => '28 ke atas']. */
    private function rentangSkor(string $sub): array
    {
        $batas = config("assesmen.batas.$sub");
        $hasil = [];
        $mulai = 0;

        foreach (config('assesmen.kode_kategori') as $i => $kode) {
            if (isset($batas[$i])) {
                $hasil[$kode] = $mulai . ' - ' . $batas[$i];
                $mulai        = $batas[$i] + 1;
            } else {
                $hasil[$kode] = $mulai . ' ke atas';
            }
        }

        return $hasil;
    }

    private function labelPenyebab(string $kode): string
    {
        return config('assesmen.label_penyebab')[$kode] ?? Str::headline($kode);
    }

    /**
     * Persen bulat yang selalu berjumlah 100 (metode sisa terbesar). Jumlah nol = semua 0.
     *
     * @param array<string,int> $angka
     * @return array<string,int>
     */
    public static function persenBulat(array $angka): array
    {
        $total = array_sum($angka);
        if ($total <= 0) {
            return array_map(fn () => 0, $angka);
        }

        $dasar = [];
        $sisa  = [];
        foreach ($angka as $k => $n) {
            $nilai    = $n / $total * 100;
            $dasar[$k] = (int) floor($nilai);
            $sisa[$k]  = $nilai - $dasar[$k];
        }

        $kurang = 100 - array_sum($dasar);
        arsort($sisa); // sisa terbesar dulu; urutan sama dipertahankan (pengurutan PHP 8 stabil)
        foreach (array_keys($sisa) as $k) {
            if ($kurang <= 0) {
                break;
            }
            $dasar[$k]++;
            $kurang--;
        }

        return $dasar;
    }
}
