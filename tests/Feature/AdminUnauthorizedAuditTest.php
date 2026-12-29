<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminUnauthorizedAuditTest extends TestCase
{
    use DatabaseTransactions;

    public function test_akses_admin_tanpa_login_ditolak_dan_dicatat(): void
    {
        // Mengakses halaman jadwal tanpa session admin
        $response = $this->get(route('admin.jadwal.index'));

        // Memastikan pengunjung diarahkan ke halaman login
        $response->assertRedirect(route('admin.login'));

        // Memastikan percobaan akses tercatat di audit_logs
        $this->assertDatabaseHas('audit_logs', [
            'actor' => 'guest',
            'action' => 'UNAUTHORIZED_ACCESS',
            'object' => 'admin.jadwal.index',
            'result' => 'FAILED',
        ]);

        // Memeriksa detail percobaan akses
        $log = DB::table('audit_logs')
            ->where('actor', 'guest')
            ->where('action', 'UNAUTHORIZED_ACCESS')
            ->where('object', 'admin.jadwal.index')
            ->first();

        $this->assertNotNull($log);

        $details = json_decode($log->details, true);

        $this->assertSame('GET', $details['method']);
        $this->assertSame(
            'Admin session tidak ditemukan',
            $details['reason']
        );
    }
}
