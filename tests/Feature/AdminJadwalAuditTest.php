<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminJadwalAuditTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_create_update_delete_jadwal_tercatat_di_audit_logs(): void
    {
        $session = [
            'admin_logged_in' => true,
            'admin_id' => 1,
        ];

        // 1. CREATE jadwal
        $response = $this->withSession($session)
            ->post(route('admin.jadwal.store'), [
                'tanggal' => now()->addDays(7)->format('Y-m-d'),
                'jam_mulai' => '09:00',
                'jam_selesai' => '10:00',
                'kuota_maksimal' => 5,
            ]);

        $response->assertRedirect(route('admin.jadwal.index'));

        $jadwal = DB::table('jadwal_sesi')
            ->latest('id_jadwal')
            ->first();

        $this->assertNotNull($jadwal);

        $object = 'jadwal_sesi:' . $jadwal->id_jadwal;

        // Pastikan CREATE tercatat
        $this->assertDatabaseHas('audit_logs', [
            'actor' => 'admin:1',
            'action' => 'CREATE',
            'object' => $object,
            'result' => 'SUCCESS',
        ]);

        // 2. UPDATE jadwal
        $response = $this->withSession($session)
            ->put(route('admin.jadwal.update', $jadwal->id_jadwal), [
                'tanggal' => now()->addDays(8)->format('Y-m-d'),
                'jam_mulai' => '10:00',
                'jam_selesai' => '11:00',
                'kuota_maksimal' => 6,
            ]);

        $response->assertRedirect(route('admin.jadwal.index'));

        // Pastikan UPDATE tercatat
        $this->assertDatabaseHas('audit_logs', [
            'actor' => 'admin:1',
            'action' => 'UPDATE',
            'object' => $object,
            'result' => 'SUCCESS',
        ]);

        // 3. DELETE jadwal
        $response = $this->withSession($session)
            ->delete(route('admin.jadwal.destroy', $jadwal->id_jadwal));

        $response->assertRedirect(route('admin.jadwal.index'));

        // Pastikan DELETE tercatat
        $this->assertDatabaseHas('audit_logs', [
            'actor' => 'admin:1',
            'action' => 'DELETE',
            'object' => $object,
            'result' => 'SUCCESS',
        ]);

        // Pastikan ketiga aktivitas menggunakan objek yang sama
        $actions = DB::table('audit_logs')
            ->where('object', $object)
            ->orderBy('id_log')
            ->pluck('action')
            ->toArray();

        $this->assertSame(
            ['CREATE', 'UPDATE', 'DELETE'],
            $actions
        );
    }
}
