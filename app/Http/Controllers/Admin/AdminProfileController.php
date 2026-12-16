<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;

class AdminProfileController extends Controller
{
    private const DEFAULT_AVATAR = 'images/admin/default-avatar.svg';

    /**
     * Tampilkan halaman Profil Admin.
     */
    public function index()
    {
        $admin = $this->resolveAdmin();

        $namaAdmin    = $admin->nama ?? Session::get('admin_nama', 'Admin');
        $emailAdmin   = $admin->email ?? Session::get('admin_email', '');
        $teleponAdmin = $admin->no_hp ?? '';
        $peranAdmin   = ucfirst($admin->role ?? 'Admin');
        $fotoAdmin    = $this->resolvePhotoUrl($admin?->foto_profil);

        return view('admin.profile.index', compact(
            'namaAdmin',
            'emailAdmin',
            'teleponAdmin',
            'peranAdmin',
            'fotoAdmin'
        ));
    }

    /**
     * Perbarui informasi akun admin.
     */
    public function updateProfile(Request $request)
    {
        $admin = $this->resolveAdmin();
        if (! $admin) {
            return redirect()->route('admin.profile')
                ->withErrors(['profile' => 'Data admin tidak ditemukan.']);
        }

        $validated = $request->validate([
            'nama'    => 'required|string|max:100',
            'email'   => [
                'required',
                'email',
                'max:100',
                Rule::unique('pengguna', 'email')->ignore($admin->id_user, 'id_user'),
            ],
            'telepon' => 'nullable|string|max:20',
        ], [
            'nama.required'  => 'Nama lengkap wajib diisi.',
            'nama.max'       => 'Nama lengkap maksimal 100 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email'    => 'Format email tidak valid.',
            'email.max'      => 'Email maksimal 100 karakter.',
            'email.unique'   => 'Email sudah digunakan oleh pengguna lain.',
            'telepon.max'    => 'Nomor telepon maksimal 20 karakter.',
        ]);

        $admin->update([
            'nama'  => $validated['nama'],
            'email' => $validated['email'],
            'no_hp' => $validated['telepon'] !== '' ? $validated['telepon'] : null,
        ]);

        Session::put('admin_nama', $admin->nama);
        Session::put('admin_email', $admin->email);

        return redirect()->route('admin.profile')
            ->with('success', 'Informasi akun admin berhasil diperbarui.');
    }

    /**
     * Perbarui kata sandi admin.
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:6|confirmed',
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required'         => 'Kata sandi baru wajib diisi.',
            'password.min'              => 'Kata sandi baru minimal 6 karakter.',
            'password.confirmed'        => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $admin = $this->resolveAdmin();
        if (! $admin) {
            return redirect()->route('admin.profile')
                ->withErrors(['password' => 'Data admin tidak ditemukan.']);
        }

        if (! Hash::check($request->current_password, $admin->kata_sandi)) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.']);
        }

        $admin->update([
            'kata_sandi' => Hash::make($request->password),
        ]);

        return redirect()->route('admin.profile')
            ->with('success', 'Kata sandi admin berhasil diperbarui.');
    }

    /**
     * Ubah foto profil admin.
     */
    public function updatePhoto(Request $request)
    {
        $request->validate([
            'foto' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ], [
            'foto.required' => 'File foto profil wajib dipilih.',
            'foto.image'    => 'File harus berupa gambar.',
            'foto.mimes'    => 'Format foto harus JPEG, PNG, atau JPG.',
            'foto.max'      => 'Ukuran foto maksimal 2 MB.',
        ]);

        $admin = $this->resolveAdmin();
        if (! $admin) {
            return redirect()->route('admin.profile')
                ->withErrors(['foto' => 'Data admin tidak ditemukan.']);
        }

        $file = $request->file('foto');
        $fileName = 'admin_' . $admin->id_user . '_' . time() . '.' . $file->getClientOriginalExtension();
        $relativePath = 'images/admin/' . $fileName;

        $file->move(public_path('images/admin'), $fileName);

        $this->deleteOldPhotoFile($admin->foto_profil);

        $admin->update(['foto_profil' => $relativePath]);
        Session::put('admin_foto', $relativePath);

        return redirect()->route('admin.profile')
            ->with('success', 'Foto profil admin berhasil diubah.');
    }

    /**
     * Hapus foto profil admin (reset ke avatar default).
     */
    public function deletePhoto()
    {
        $admin = $this->resolveAdmin();

        if ($admin) {
            $this->deleteOldPhotoFile($admin->foto_profil);
            $admin->update(['foto_profil' => null]);
        }

        Session::forget('admin_foto');

        return redirect()->route('admin.profile')
            ->with('success', 'Foto profil berhasil dihapus.');
    }

    private function resolveAdmin(): ?Pengguna
    {
        $adminId = Session::get('admin_id');

        if ($adminId) {
            return Pengguna::where('id_user', $adminId)
                ->where('role', 'admin')
                ->first();
        }

        return Pengguna::where('role', 'admin')->first();
    }

    private function resolvePhotoUrl(?string $path): string
    {
        if (! $path) {
            return asset(self::DEFAULT_AVATAR);
        }

        return str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
            ? $path
            : asset(ltrim($path, '/'));
    }

    private function deleteOldPhotoFile(?string $path): void
    {
        if (! $path || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }

        $normalized = ltrim($path, '/');
        if ($normalized === self::DEFAULT_AVATAR) {
            return;
        }

        $fullPath = public_path($normalized);
        if (File::exists($fullPath) && File::isFile($fullPath)) {
            File::delete($fullPath);
        }
    }
}
