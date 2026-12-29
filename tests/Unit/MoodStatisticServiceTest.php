<?php

namespace Tests\Unit;

use App\Services\MoodStatisticService;
use PHPUnit\Framework\TestCase;

class MoodStatisticServiceTest extends TestCase
{
    public function test_menghitung_rata_rata_mood(): void
    {
        $hasil = (new MoodStatisticService())->rataRata(['positif', 'netral', 'negatif', 'positif']);

        $this->assertEquals(2.25, $hasil);
    }

    public function test_data_kosong_menghasilkan_null(): void
    {
        $this->assertNull((new MoodStatisticService())->rataRata([]));
    }

    public function test_data_grafik_per_tanggal(): void
    {
        $grafik = (new MoodStatisticService())->dataGrafik([
            ['tanggal' => '2026-12-02', 'kategori' => 'positif'],
            ['tanggal' => '2026-12-01', 'kategori' => 'positif'],
            ['tanggal' => '2026-12-01', 'kategori' => 'negatif'],
        ]);

        $this->assertCount(2, $grafik);
        $this->assertEquals('2026-12-01', $grafik[0]['tanggal']);
        $this->assertEquals(2.0, $grafik[0]['rata_rata']);
        $this->assertEquals(3.0, $grafik[1]['rata_rata']);
    }
}
