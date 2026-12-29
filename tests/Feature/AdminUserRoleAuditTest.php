<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserRoleAuditTest extends TestCase
{
    use DatabaseTransactions;

    public function test_perubahan_role_pengguna_tercatat_di_audit_logs(): void
    {
        // Membuat pengguna dummy dengan role user
        $userId = DB::table('pengguna')->insertGetId([
            'nama' => 'User Test Audit',
            'email' => 'user.audit.test@example.com',
            'role' => 'user',
            'kata_sandi' => Hash::make('password123'),
        ]);

        // Simulasi admin yang sedang login
        $session = [
            'admin_logged_in' => true,
            'admin_id' => 1,
        ];

        // Mengubah role user menjadi konselor
        $response = $this->withSession($session)
            ->put(route('admin.users.update', $userId), [
                'nama' => 'User Test Audit',
                'email' => 'user.audit.test@example.com',
                'role' => 'konselor',
                'nim' => '',
                'sip' => '',
                'no_hp' => '',
                'prodi' => '',
                'jurusan' => '',
            ]);

        $response->assertRedirect(route('admin.users.index'));

        // Memastikan role berhasil berubah
        $this->assertDatabaseHas('pengguna', [
            'id_user' => $userId,
            'role' => 'konselor',
        ]);

        // Memastikan audit perubahan role tercatat
        $this->assertDatabaseHas('audit_logs', [
            'actor' => 'admin:1',
            'action' => 'ROLE_CHANGE',
            'object' => 'pengguna:' . $userId,
            'result' => 'SUCCESS',
        ]);

        // Memeriksa detail role lama dan role baru
        $log = DB::table('audit_logs')
            ->where('object', 'pengguna:' . $userId)
            ->where('action', 'ROLE_CHANGE')
            ->first();

        $this->assertNotNull($log);

        $details = json_decode($log->details, true);

        $this->assertSame('user', $details['role_lama']);
        $this->assertSame('konselor', $details['role_baru']);
    }
}
