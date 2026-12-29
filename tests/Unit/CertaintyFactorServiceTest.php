<?php

namespace Tests\Unit;

use App\Services\CertaintyFactorService;
use PHPUnit\Framework\TestCase;

class CertaintyFactorServiceTest extends TestCase
{
    public function test_tanpa_gejala_hasilnya_null(): void
    {
        $hasil = (new CertaintyFactorService())->hitung([]);

        $this->assertNull($hasil);
    }

    public function test_dua_gejala_digabungkan(): void
    {
        $hasil = (new CertaintyFactorService())->hitung([
            ['pakar' => 0.8, 'user' => 0.5], // 0.40
            ['pakar' => 0.6, 'user' => 1.0], // 0.60
        ]);

        $this->assertNotNull($hasil);
        // 0.4 + 0.6 x (1 - 0.4) = 0.76
        $this->assertEqualsWithDelta(0.76, $hasil, 0.0001);
    }
}
