<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\KonsultasiException;
use App\Http\Controllers\Controller;
use App\Models\SesiKonsultasi;
use App\Services\KonsultasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;

class AdminKonsultasiController extends Controller
{
    public function __construct(private KonsultasiService $konsultasi) {}

    public function index(Request $request)
    {
        $status = (string) $request->query('status', '');

        $query = SesiKonsultasi::with(['jadwal', 'konselor:id_user,nama', 'user:id_user,nama_anonim']);

        if (in_array($status, ['menunggu', 'berlangsung', 'selesai', 'dibatalkan'], true)) {
            $query->where('status', $status);
        }

        $sesi = $query->orderByDesc('id_sesi_konsultasi')->paginate(10)->withQueryString();

        return view('admin.konsultasi.index', compact('sesi', 'status'));
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'status'  => ['required', Rule::in(['menunggu', 'berlangsung', 'selesai', 'dibatalkan'])],
            'catatan' => 'nullable|string|max:2000',
        ], [
            'status.required' => 'Status wajib dipilih.',
            'status.in'       => 'Status tidak valid.',
            'catatan.max'     => 'Catatan maksimal 2000 karakter.',
        ]);

        try {
            $this->konsultasi->ubahStatus(
                $id, $data['status'], $data['catatan'] ?? null, (int) Session::get('admin_id')
            );
        } catch (KonsultasiException $e) {
            return redirect()->route('admin.konsultasi.index')->withErrors(['status' => $e->getMessage()]);
        }

        return redirect()->route('admin.konsultasi.index')->with('success', 'Sesi berhasil diperbarui.');
    }
}
