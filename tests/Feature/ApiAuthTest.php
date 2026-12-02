<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Route uji sementara untuk verifikasi middleware role
        Route::middleware(['auth:sanctum', 'role:admin'])->get('/api/_test/admin-only', fn () => response()->json(['ok' => true]));
        Route::middleware('role:konselor')->get('/api/_test/role-only', fn () => response()->json(['ok' => true]));
    }

    public function test_user_can_register_with_default_role_and_hidden_sensitive_fields(): void
    {
        $response = $this->postJson('/api/register', [
            'nama'                  => 'Mahasiswa Uji',
            'email'                 => 'mahasiswa@example.com',
            'password'              => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'nama_anonim'           => 'Langit Pagi',
            'prodi'                 => 'TRPL',
            'jurusan'               => 'Teknik Informatika',
            'nim'                   => '2026000001',
            'no_hp'                 => '081234567890',
            'role'                  => 'admin', // harus diabaikan, tetap 'user'
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.pengguna.email', 'mahasiswa@example.com')
            ->assertJsonPath('data.pengguna.role', 'user')
            ->assertJsonMissingPath('data.pengguna.kata_sandi')
            ->assertJsonMissingPath('data.pengguna.kode_otp')
            ->assertJsonMissingPath('data.pengguna.otp_kedaluwarsa');

        $pengguna = Pengguna::where('email', 'mahasiswa@example.com')->firstOrFail();
        $this->assertSame('user', $pengguna->role);
        $this->assertTrue(Hash::check('rahasia123', $pengguna->kata_sandi));
    }

    public function test_user_can_login_fetch_me_and_logout_on_root_api_routes(): void
    {
        Pengguna::create([
            'nama'       => 'User Biasa',
            'role'       => 'user',
            'email'      => 'user@example.com',
            'kata_sandi' => Hash::make('password123'),
        ]);

        $login = $this->postJson('/api/login', [
            'email'    => 'user@example.com',
            'password' => 'password123',
        ]);

        $login->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonMissingPath('data.pengguna.kata_sandi');

        $token = $login->json('data.token');

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'user@example.com')
            ->assertJsonMissingPath('data.kata_sandi');

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertUnauthorized();
    }

    public function test_legacy_v1_login_continues_to_accept_kata_sandi(): void
    {
        Pengguna::create([
            'nama'       => 'User V1',
            'role'       => 'user',
            'email'      => 'v1@example.com',
            'kata_sandi' => Hash::make('password123'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email'      => 'v1@example.com',
            'kata_sandi' => 'password123',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['token', 'token_type', 'pengguna']]);
    }

    public function test_role_middleware_returns_401_when_unauthenticated_and_403_when_forbidden(): void
    {
        $this->getJson('/api/_test/admin-only')->assertUnauthorized();
        $this->getJson('/api/_test/role-only')->assertUnauthorized();

        $user = Pengguna::create([
            'nama'       => 'Mahasiswa',
            'role'       => 'user',
            'email'      => 'mhs@example.com',
            'kata_sandi' => Hash::make('password123'),
        ]);
        $userToken = $user->createToken('test')->plainTextToken;

        $this->withToken($userToken)
            ->getJson('/api/_test/admin-only')
            ->assertForbidden();

        $admin = Pengguna::create([
            'nama'       => 'Admin',
            'role'       => 'admin',
            'email'      => 'admin@example.com',
            'kata_sandi' => Hash::make('password123'),
        ]);
        $adminToken = $admin->createToken('test')->plainTextToken;

        $this->app['auth']->forgetGuards();

        $this->withToken($adminToken)
            ->getJson('/api/_test/admin-only')
            ->assertOk()
            ->assertJson(['ok' => true]);
    }

    public function test_otp_locks_after_five_wrong_attempts_and_resets_on_new_otp(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        config([
            'app.debug'    => true,
            'mail.default' => 'log',
        ]);

        Pengguna::create([
            'nama'       => 'User OTP',
            'role'       => 'user',
            'email'      => 'otp@example.com',
            'kata_sandi' => Hash::make('password123'),
        ]);

        $otpRes = $this->postJson('/api/v1/auth/password/otp', ['email' => 'otp@example.com'])->assertOk();
        $otpBenar = $otpRes->json('data.otp_pengujian');
        $this->assertNotEmpty($otpBenar);

        for ($i = 1; $i <= 4; $i++) {
            $this->postJson('/api/v1/auth/password/verify', [
                'email' => 'otp@example.com',
                'otp'   => '000000',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/password/verify', [
            'email' => 'otp@example.com',
            'otp'   => '000000',
        ])
            ->assertStatus(429)
            ->assertJsonPath('message', 'Terlalu banyak percobaan salah, silakan minta kode OTP baru');

        // OTP lama sudah dihapus meskipun OTP yang benar dikirim
        $this->postJson('/api/v1/auth/password/verify', [
            'email' => 'otp@example.com',
            'otp'   => $otpBenar,
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Tidak ada permintaan reset kata sandi aktif.');

        // Kirim OTP baru dan verifikasi dengan benar
        $otpRes2 = $this->postJson('/api/v1/auth/password/otp', ['email' => 'otp@example.com'])->assertOk();
        $otpBaru = $otpRes2->json('data.otp_pengujian');
        $this->assertNotEmpty($otpBaru);

        $this->postJson('/api/v1/auth/password/verify', [
            'email' => 'otp@example.com',
            'otp'   => $otpBaru,
        ])
            ->assertOk()
            ->assertJsonStructure(['data' => ['reset_token']]);
    }

    public function test_verify_password_otp_route_is_throttled_after_five_requests(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/v1/auth/password/verify', [
                'email' => 'throttle@example.com',
                'otp'   => '000000',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/password/verify', [
            'email' => 'throttle@example.com',
            'otp'   => '000000',
        ])->assertStatus(429);
    }
}
