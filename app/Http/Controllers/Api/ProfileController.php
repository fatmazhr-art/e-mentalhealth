<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    use ApiResponse;

    /**
     * Ambil data profil pengguna yang sedang login.
     */
    public function show(Request $request)
    {
        return $this->success($request->user(), 'Berhasil');
    }

    /**
     * Perbarui data profil pengguna.
     */
    public function update(Request $request)
    {
        $pengguna = $request->user();

        $isKonselor = $pengguna->role === 'konselor';

        $rules = [
            'nama' => 'required|string|max:100',

            'nama_anonim' => $isKonselor
                ? 'nullable|string|max:100'
                : [
                    'required',
                    'string',
                    'max:100',
                    Rule::unique('pengguna', 'nama_anonim')
                        ->ignore($pengguna->id_user, 'id_user'),
                ],

            'email' => [
                'required',
                'email',
                'max:100',
                Rule::unique('pengguna', 'email')
                    ->ignore($pengguna->id_user, 'id_user'),
            ],

            'nim' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('pengguna', 'nim')
                    ->ignore($pengguna->id_user, 'id_user'),
            ],

            'no_hp' => 'nullable|string|max:20',

            'jurusan' => $isKonselor
                ? 'nullable|string'
                : [
                    'required',
                    'string',
                    Rule::in(array_keys(config('kampus.jurusan_prodi', []))),
                ],

            'prodi' => $isKonselor
                ? 'nullable|string'
                : [
                    'required',
                    'string',
                    Rule::in(
                        config(
                            'kampus.jurusan_prodi.' . $request->input('jurusan'),
                            []
                        )
                    ),
                ],
        ];

        $validator = Validator::make(
            $request->all(),
            $rules,
            $this->validationMessages()
        );

        if ($validator->fails()) {
            return $this->error(
                $validator->errors()->first(),
                $validator->errors(),
                422
            );
        }

        $validated = $validator->validated();

        $pengguna->update([
            'nama' => $validated['nama'],
            'nama_anonim' => $isKonselor
                ? null
                : $validated['nama_anonim'],
            'email' => $validated['email'],
            'no_hp' => !empty($validated['no_hp'])
                ? $validated['no_hp']
                : null,
            'prodi' => $isKonselor
                ? null
                : $validated['prodi'],
            'jurusan' => $isKonselor
                ? null
                : $validated['jurusan'],
            'nim' => array_key_exists('nim', $validated)
                ? ($validated['nim'] ?: null)
                : $pengguna->nim,
        ]);

        $pengguna->refresh();

        return $this->success(
            $pengguna,
            'Profil berhasil diperbarui.'
        );
    }

    /**
     * Unggah atau ganti foto profil pengguna.
     */
    public function uploadPhoto(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'foto' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ], $this->validationMessages());

        if ($validator->fails()) {
            return $this->error(
                $validator->errors()->first(),
                $validator->errors(),
                422
            );
        }

        $pengguna = $request->user();
        $file = $request->file('foto');

        $directory = public_path('images/profil');

        if (!File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $fileName = 'profil_' . $pengguna->id_user . '_' . time() . '.' .
            $file->getClientOriginalExtension();

        $relativePath = 'images/profil/' . $fileName;

        $file->move($directory, $fileName);

        $this->deleteOldPhotoFile($pengguna->foto_profil);

        $pengguna->update([
            'foto_profil' => $relativePath,
        ]);

        $pengguna->refresh();

        return $this->success(
            $pengguna,
            'Foto profil berhasil diperbarui.'
        );
    }

    /**
     * Hapus foto profil pengguna.
     */
    public function deletePhoto(Request $request)
    {
        $pengguna = $request->user();

        $this->deleteOldPhotoFile($pengguna->foto_profil);

        $pengguna->update([
            'foto_profil' => null,
        ]);

        $pengguna->refresh();

        return $this->success(
            $pengguna,
            'Foto profil berhasil dihapus.'
        );
    }

    /**
     * Ganti kata sandi pengguna.
     */
    public function updatePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'kata_sandi_lama' => 'required|string',
            'kata_sandi' => 'required|string|min:8|confirmed',
        ], $this->validationMessages());

        if ($validator->fails()) {
            return $this->error(
                $validator->errors()->first(),
                $validator->errors(),
                422
            );
        }

        $validated = $validator->validated();
        $pengguna = $request->user();

        if (!Hash::check($validated['kata_sandi_lama'], $pengguna->kata_sandi)) {
            return $this->error('Kata sandi lama tidak sesuai.', [
                'kata_sandi_lama' => ['Kata sandi lama tidak sesuai.'],
            ], 422);
        }

        if (Hash::check($validated['kata_sandi'], $pengguna->kata_sandi)) {
            return $this->error(
                'Kata sandi baru harus berbeda dari kata sandi lama.',
                [
                    'kata_sandi' => [
                        'Kata sandi baru harus berbeda dari kata sandi lama.',
                    ],
                ],
                422
            );
        }

        $pengguna->update([
            'kata_sandi' => Hash::make($validated['kata_sandi']),
        ]);

        $currentTokenId = $pengguna->currentAccessToken()?->id;

        if ($currentTokenId !== null) {
            $pengguna->tokens()
                ->where('id', '!=', $currentTokenId)
                ->delete();
        }

        return $this->success(null, 'Kata sandi berhasil diperbarui.');
    }

    private function deleteOldPhotoFile(?string $path): void
    {
        if (
            !$path ||
            str_starts_with($path, 'http://') ||
            str_starts_with($path, 'https://')
        ) {
            return;
        }

        $fullPath = public_path(ltrim($path, '/'));

        if (File::exists($fullPath) && File::isFile($fullPath)) {
            File::delete($fullPath);
        }
    }

    private function validationMessages(): array
    {
        return [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.max' => 'Nama lengkap maksimal 100 karakter.',

            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 100 karakter.',
            'email.unique' => 'Email sudah digunakan oleh pengguna lain.',

            'no_hp.max' => 'Nomor HP maksimal 20 karakter.',

            'jurusan.required' => 'Jurusan wajib dipilih.',
            'jurusan.in' => 'Jurusan tidak tersedia.',
            'prodi.required' => 'Program studi wajib dipilih.',
            'prodi.in' => 'Program studi tidak sesuai dengan jurusan yang dipilih.',

            'foto.required' => 'File foto profil wajib dipilih.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPEG, PNG, atau JPG.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',

            'kata_sandi_lama.required' => 'Kata sandi lama wajib diisi.',
            'kata_sandi.required' => 'Kata sandi baru wajib diisi.',
            'kata_sandi.min' => 'Kata sandi baru minimal 8 karakter.',
            'kata_sandi.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',

            'nama_anonim.required' => 'Nama anonim wajib diisi.',
            'nama_anonim.max' => 'Nama anonim maksimal 100 karakter.',
            'nama_anonim.unique' => 'Nama samaran sudah digunakan. Silakan gunakan nama lain.',

            'nim.max' => 'NIM maksimal 20 karakter.',
            'nim.unique' => 'NIM sudah digunakan oleh pengguna lain.',
        ];
    }
}
