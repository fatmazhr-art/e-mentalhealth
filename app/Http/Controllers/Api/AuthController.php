<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    use ApiResponse;

    /**
     * Registrasi pengguna baru (role default 'user').
     */
    public function register(Request $request)
    {
        $passwordField = $this->resolvePasswordField($request);

        $validated = $request->validate([
            'nama'         => 'required|string|max:100',
            'email'        => 'required|email|max:100|unique:pengguna,email',
            $passwordField => 'required|string|min:6',
            'nama_anonim'  => 'nullable|string|max:50|unique:pengguna,nama_anonim',
            'prodi'        => 'nullable|string|max:100',
            'jurusan'      => 'nullable|string|max:100',
            'nim'          => 'nullable|string|max:20|unique:pengguna,nim',
            'no_hp'        => 'nullable|string|max:20',
        ]);

        $pengguna = Pengguna::create([
            'nama'        => $validated['nama'],
            'nama_anonim' => $validated['nama_anonim'] ?? null,
            'role'        => 'user',
            'prodi'       => $validated['prodi'] ?? null,
            'jurusan'     => $validated['jurusan'] ?? null,
            'nim'         => $validated['nim'] ?? null,
            'no_hp'       => $validated['no_hp'] ?? null,
            'email'       => $validated['email'],
            'kata_sandi'  => Hash::make($validated[$passwordField]),
        ]);

        $pengguna->refresh();

        $token = $pengguna->createToken('api-token')->plainTextToken;

        return $this->success([
            'token'      => $token,
            'token_type' => 'Bearer',
            'pengguna'   => $pengguna,
        ], 'Registrasi berhasil', 201);
    }

    public function login(Request $request)
    {
        $passwordField = $this->resolvePasswordField($request);

        $validated = $request->validate([
            'email'        => 'required|email',
            $passwordField => 'required|string',
        ]);

        $pengguna = Pengguna::where('email', $validated['email'])->first();

        if (! $pengguna || ! Hash::check($validated[$passwordField], $pengguna->kata_sandi)) {
            return $this->error('Email atau kata sandi salah', null, 401);
        }

        $token = $pengguna->createToken('api-token')->plainTextToken;

        return $this->success([
            'token'      => $token,
            'token_type' => 'Bearer',
            'pengguna'   => $pengguna,
        ], 'Login berhasil');
    }

    public function me(Request $request)
    {
        return $this->success($request->user());
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this->success(null, 'Logout berhasil');
    }

    /**
     * Gunakan `password` sebagai standar input, tetap mendukung `kata_sandi` pada /api/v1/auth/*.
     */
    private function resolvePasswordField(Request $request): string
    {
        if ($request->is('api/v1/*')) {
            return $request->has('password') && ! $request->has('kata_sandi')
                ? 'password'
                : 'kata_sandi';
        }

        return $request->has('kata_sandi') && ! $request->has('password')
            ? 'kata_sandi'
            : 'password';
    }
}
