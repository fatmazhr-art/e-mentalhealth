<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class AdminDashboardController extends Controller
{
    /**
     * KEAMANAN & PRIVASI:
     * Halaman dashboard menampilkan angka agregat kesehatan mental mahasiswa (tanpa identitas individu).
     * Akses dibatasi oleh middleware admin.auth (lihat routes/admin/dashboard.php).
     *
     * Semua angka dihitung oleh App\Services\DashboardService dari database.
     */
    public function __construct(private DashboardService $dashboard)
    {
    }

    /** Dashboard utama: KPI, distribusi agregat DASS-21, dan tabel per prodi. */
    public function index()
    {
        return view('admin.dashboard.index', array_merge(
            $this->dashboard->ringkasan(),
            $this->identitasAdmin()
        ));
    }

    /** Detail satu prodi (dibuka dengan mengklik nama prodi di tabel dashboard). */
    public function prodi(string $prodi)
    {
        $info = $this->dashboard->prodiDariSlug($prodi);
        abort_if($info === null, 404);

        return view('admin.dashboard.prodi', array_merge(
            $this->dashboard->detailProdi($info),
            $this->identitasAdmin()
        ));
    }

    /** Detail satu subskala: Depresi, Kecemasan, atau Stress (dibuka dengan mengklik batang distribusi). */
    public function detail(Request $request, string $kategori)
    {
        $slug = strtolower(trim($kategori));

        if (!$this->dashboard->kategoriValid($slug)) {
            return redirect()->route('admin.dashboard.detail', 'depresi');
        }

        $periode = $request->query('periode', '1 bulan');
        if (!in_array($periode, ['1 bulan', '7 Hari'], true)) {
            $periode = '1 bulan';
        }

        return view('admin.dashboard.detail', array_merge(
            $this->dashboard->detailKategori($slug, $periode),
            $this->identitasAdmin()
        ));
    }

    private function identitasAdmin(): array
    {
        return [
            'adminNama'  => Session::get('admin_nama', 'Admin'),
            'adminEmail' => Session::get('admin_email', ''),
        ];
    }
}
