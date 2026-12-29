<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Pengguna;
use App\Services\NamaAnonimService;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    use ApiResponse;

    private const RESET_MESSAGE = 'Jika email terdaftar, kode OTP reset kata sandi telah dikirim ke email Anda.';

    public function __construct(
        private readonly OtpService $otpService,
        private readonly NamaAnonimService $namaAnonimService
    ) {}

    /**
     * Registrasi pengguna baru (role default 'user', nama_anonim otomatis).
     */
    public function register(Request $request)
    {
        $passwordField = $this->resolvePasswordField($request);

        $validator = Validator::make($request->all(), [
            'nama'         => 'required|string|max:100',
            'email'        => 'required|email|max:100|unique:pengguna,email',
            $passwordField => 'required|string|min:8|confirmed',
            'prodi'        => 'nullable|string|max:100',
            'jurusan'      => 'nullable|string|max:100',
            'nim'          => 'nullable|string|max:20|unique:pengguna,nim',
            'no_hp'        => 'nullable|string|max:20',
        ], $this->validationMessages());

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), $validator->errors(), 422);
        }

        $validated = $validator->validated();

        $pengguna = Pengguna::create([
            'nama'        => $validated['nama'],
            'nama_anonim' => $this->namaAnonimService->generate(),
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

    /**
     * Login pengguna (admin, user, konselor).
     */
    public function login(Request $request)
    {
        $passwordField = $this->resolvePasswordField($request);

        $validator = Validator::make($request->all(), [
            'email'        => 'required|email',
            $passwordField => 'required|string',
        ], $this->validationMessages());

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), $validator->errors(), 422);
        }

        $validated = $validator->validated();

        $pengguna = Pengguna::where('email', $validated['email'])->first();

        if (! $pengguna || ! Hash::check($validated[$passwordField], $pengguna->kata_sandi)) {
            return $this->error('Email atau kata sandi salah.', null, 401);
        }

        $token = $pengguna->createToken('api-token')->plainTextToken;

        return $this->success([
            'token'      => $token,
            'token_type' => 'Bearer',
            'pengguna'   => $pengguna,
        ], 'Login berhasil');
    }

    /**
     * Data pengguna yang sedang login.
     */
    public function me(Request $request)
    {
        return $this->success($request->user());
    }

    /**
     * Memperbarui profil pengguna yang sedang login.
     */
    public function updateProfile(Request $request)
    {
        $pengguna = $request->user();

        $validator = Validator::make($request->all(), [
            'nama' => 'required|string|max:100',
            'nama_anonim' => 'required|string|max:100',
            'email' => [
                'required',
                'email',
                'max:100',
                Rule::unique('pengguna', 'email')
                    ->ignore($pengguna->id_user, 'id_user'),
            ],
            'no_hp' => 'nullable|string|max:20',
        ], $this->validationMessages());

        if ($validator->fails()) {
            return $this->error(
                $validator->errors()->first(),
                $validator->errors(),
                422
            );
        }

        $pengguna->update($validator->validated());

        return $this->success(
            $pengguna->fresh(),
            'Profil berhasil diperbarui.'
        );
    }

    /**
     * Logout dan cabut token Sanctum yang sedang dipakai.
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this->success(null, 'Logout berhasil');
    }

    /**
     * Langkah 1 reset sandi: kirim kode OTP (khusus role user dan konselor).
     */
    public function sendPasswordOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ], $this->validationMessages());

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), $validator->errors(), 422);
        }

        $pengguna = Pengguna::where('email', $validator->validated()['email'])
            ->whereIn('role', ['user', 'konselor'])
            ->first();

        $data = null;

        if ($pengguna) {
            $otp = $this->otpService->kirim($pengguna->id_user, $pengguna->email, $pengguna->nama);

            if ($this->otpService->modePengujian()) {
                $data = ['otp_pengujian' => $otp];
            }
        }

        return $this->success($data, self::RESET_MESSAGE);
    }

    /**
     * Langkah 2 reset sandi: verifikasi OTP dan terbitkan reset_token sekali pakai.
     */
    public function verifyPasswordOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'otp'   => 'required|string|size:6',
        ], $this->validationMessages());

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), $validator->errors(), 422);
        }

        $validated = $validator->validated();

        $pengguna = Pengguna::where('email', $validated['email'])
            ->whereIn('role', ['user', 'konselor'])
            ->first();

        if (! $pengguna) {
            return $this->error('Kode OTP tidak valid atau tidak ditemukan.', null, 422);
        }

        $status = $this->otpService->verifikasi($pengguna->id_user, $validated['otp']);

        if ($status === 'tidak_ada') {
            return $this->error('Tidak ada permintaan reset kata sandi aktif.', null, 422);
        }

        if ($status === 'kedaluwarsa') {
            return $this->error('Kode OTP telah kedaluwarsa. Silakan minta kode baru.', null, 422);
        }

        if ($status === 'terkunci') {
            return $this->error('Terlalu banyak percobaan salah, silakan minta kode OTP baru', null, 429);
        }

        if ($status === 'salah') {
            return $this->error('Kode OTP yang Anda masukkan salah.', null, 422);
        }

        // OTP sekali pakai: hapus segera setelah verifikasi berhasil
        $this->otpService->bersihkan($pengguna->id_user);

        $resetToken = Str::random(64);
        Cache::put(
            $this->resetTokenCacheKey($pengguna->email),
            hash('sha256', $resetToken),
            now()->addMinutes(15)
        );

        return $this->success([
            'reset_token' => $resetToken,
        ], 'Kode OTP berhasil diverifikasi.');
    }

    /**
     * Langkah 3 reset sandi: simpan kata sandi baru dan cabut semua token Sanctum.
     */
    public function resetPassword(Request $request)
    {
        $passwordField = $this->resolvePasswordField($request);

        $validator = Validator::make($request->all(), [
            'email'        => 'required|email',
            'reset_token'  => 'required|string',
            $passwordField => 'required|string|min:8|confirmed',
        ], $this->validationMessages());

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), $validator->errors(), 422);
        }

        $validated = $validator->validated();

        $pengguna = Pengguna::where('email', $validated['email'])
            ->whereIn('role', ['user', 'konselor'])
            ->first();

        $cacheKey = $this->resetTokenCacheKey($validated['email']);
        $storedHash = Cache::get($cacheKey);

        if (! $pengguna || ! is_string($storedHash) || ! hash_equals($storedHash, hash('sha256', $validated['reset_token']))) {
            return $this->error('Token reset kata sandi tidak valid atau telah kedaluwarsa.', null, 422);
        }

        $pengguna->update([
            'kata_sandi' => Hash::make($validated[$passwordField]),
        ]);

        Cache::forget($cacheKey);
        $this->otpService->bersihkan($pengguna->id_user);
        $pengguna->tokens()->delete();

        return $this->success(null, 'Kata sandi berhasil diperbarui. Silakan login kembali.');
    }

    private function resetTokenCacheKey(string $email): string
    {
        return 'password_reset_token:' . strtolower($email);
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

    private function validationMessages(): array
    {
        return [
            'nama.required'           => 'Nama lengkap wajib diisi.',
            'nama.max'                => 'Nama lengkap maksimal 100 karakter.',
            'email.required'          => 'Email wajib diisi.',
            'email.email'             => 'Format email tidak valid.',
            'email.max'               => 'Email maksimal 100 karakter.',
            'email.unique'            => 'Email sudah terdaftar.',
            'nim.max'                 => 'NIM maksimal 20 karakter.',
            'nim.unique'              => 'NIM sudah terdaftar.',
            'prodi.max'               => 'Program studi maksimal 100 karakter.',
            'jurusan.max'             => 'Jurusan maksimal 100 karakter.',
            'no_hp.max'               => 'Nomor HP maksimal 20 karakter.',
            'kata_sandi.required'     => 'Kata sandi wajib diisi.',
            'kata_sandi.min'          => 'Kata sandi minimal 8 karakter.',
            'kata_sandi.confirmed'    => 'Konfirmasi kata sandi tidak cocok.',
            'password.required'       => 'Kata sandi wajib diisi.',
            'password.min'            => 'Kata sandi minimal 8 karakter.',
            'password.confirmed'      => 'Konfirmasi kata sandi tidak cocok.',
            'otp.required'            => 'Kode OTP wajib diisi.',
            'otp.size'                => 'Kode OTP harus berjumlah 6 digit.',
            'reset_token.required'    => 'Token reset kata sandi wajib diisi.',
        ];
    }
}
