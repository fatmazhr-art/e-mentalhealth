<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    /**
     * Tampilkan daftar pengguna dengan pencarian, filter role, ringkasan, dan paginasi 10.
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $role = trim((string) $request->query('role', ''));

        $query = Pengguna::query();

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('nama', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('nim', 'like', "%{$q}%");
            });
        }

        if (in_array($role, ['admin', 'user', 'konselor'], true)) {
            $query->where('role', $role);
        }

        $users = $query->orderByDesc('id_user')->paginate(10)->withQueryString();

        $ringkasanRole = Pengguna::select('role', DB::raw('COUNT(*) as total'))
            ->groupBy('role')
            ->pluck('total', 'role');

        $totalAdmin    = (int) ($ringkasanRole['admin'] ?? 0);
        $totalUser     = (int) ($ringkasanRole['user'] ?? 0);
        $totalKonselor = (int) ($ringkasanRole['konselor'] ?? 0);
        $totalSemua    = $totalAdmin + $totalUser + $totalKonselor;

        $currentAdminId = Session::get('admin_id');

        return view('admin.users.index', compact(
            'users',
            'q',
            'role',
            'totalAdmin',
            'totalUser',
            'totalKonselor',
            'totalSemua',
            'currentAdminId'
        ));
    }

    /**
     * Ambil data satu pengguna dalam format JSON untuk modal edit.
     */
    public function show(int $id)
    {
        $pengguna = Pengguna::findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $pengguna,
        ]);
    }

    /**
     * Perbarui data pengguna.
     */
    public function update(Request $request, int $id)
    {
        $pengguna = Pengguna::findOrFail($id);
        $currentAdminId = Session::get('admin_id');

        $validated = $request->validate([
            'nama'    => 'required|string|max:100',
            'email'   => [
                'required',
                'email',
                'max:100',
                Rule::unique('pengguna', 'email')->ignore($pengguna->id_user, 'id_user'),
            ],
            'role'    => ['required', Rule::in(['admin', 'user', 'konselor'])],
            'nim'     => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('pengguna', 'nim')->ignore($pengguna->id_user, 'id_user'),
            ],
            'sip'     => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('pengguna', 'sip')->ignore($pengguna->id_user, 'id_user'),
            ],
            'no_hp'   => 'nullable|string|max:20',
            'prodi'   => 'nullable|string|max:100',
            'jurusan' => 'nullable|string|max:100',
        ], [
            'nama.required'  => 'Nama lengkap wajib diisi.',
            'nama.max'       => 'Nama lengkap maksimal 100 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email'    => 'Format email tidak valid.',
            'email.max'      => 'Email maksimal 100 karakter.',
            'email.unique'   => 'Email sudah digunakan oleh pengguna lain.',
            'role.required'  => 'Role wajib dipilih.',
            'role.in'        => 'Role tidak valid.',
            'nim.max'        => 'NIM maksimal 20 karakter.',
            'nim.unique'     => 'NIM sudah digunakan oleh pengguna lain.',
            'sip.max'        => 'SIP maksimal 50 karakter.',
            'sip.unique'     => 'SIP sudah digunakan oleh pengguna lain.',
            'no_hp.max'      => 'Nomor HP maksimal 20 karakter.',
            'prodi.max'      => 'Program studi maksimal 100 karakter.',
            'jurusan.max'    => 'Jurusan maksimal 100 karakter.',
        ]);

        // Admin tidak boleh menurunkan role akunnya sendiri
        if ((int) $pengguna->id_user === (int) $currentAdminId && $validated['role'] !== 'admin') {
            return redirect()->route('admin.users.index')
                ->withErrors(['role' => 'Anda tidak dapat menurunkan role akun Anda sendiri.']);
        }

        $pengguna->update([
            'nama'    => $validated['nama'],
            'email'   => $validated['email'],
            'role'    => $validated['role'],
            'nim'     => $this->nullIfEmpty($validated['nim'] ?? null),
            'sip'     => $this->nullIfEmpty($validated['sip'] ?? null),
            'no_hp'   => $this->nullIfEmpty($validated['no_hp'] ?? null),
            'prodi'   => $this->nullIfEmpty($validated['prodi'] ?? null),
            'jurusan' => $this->nullIfEmpty($validated['jurusan'] ?? null),
        ]);

        if ((int) $pengguna->id_user === (int) $currentAdminId) {
            Session::put('admin_nama', $pengguna->nama);
            Session::put('admin_email', $pengguna->email);
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    /**
     * Hapus pengguna (admin tidak boleh menghapus akunnya sendiri).
     */
    public function destroy(int $id)
    {
        $pengguna = Pengguna::findOrFail($id);
        $currentAdminId = Session::get('admin_id');

        if ((int) $pengguna->id_user === (int) $currentAdminId) {
            return redirect()->route('admin.users.index')
                ->withErrors(['delete' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        $pengguna->delete();

        return redirect()->route('admin.users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }

    private function nullIfEmpty(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
