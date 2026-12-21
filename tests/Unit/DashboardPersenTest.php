<?php

namespace Tests\Unit;

use App\Services\DashboardService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Persen pada dashboard dibulatkan dengan metode sisa terbesar agar selalu berjumlah 100
 * (persen yang dibulatkan satu per satu bisa berjumlah 99 atau 101).
 * Jalankan: php artisan test --filter=DashboardPersenTest
 */
class DashboardPersenTest extends TestCase
{
    public static function kasus(): array
    {
        return [
            'sudah bulat'               => [['a' => 55, 'b' => 20, 'c' => 10, 'd' => 15, 'e' => 0], ['a' => 55, 'b' => 20, 'c' => 10, 'd' => 15, 'e' => 0]],
            'tiga sama besar'           => [['a' => 1, 'b' => 1, 'c' => 1], ['a' => 34, 'b' => 33, 'c' => 33]],
            'sisa terbesar mendapat +1' => [['a' => 2, 'b' => 1, 'c' => 0], ['a' => 67, 'b' => 33, 'c' => 0]],
            'satu kategori'             => [['a' => 5], ['a' => 100]],
            'jumlah nol'                => [['a' => 0, 'b' => 0], ['a' => 0, 'b' => 0]],
            'tujuh sama besar'          => [
                ['a' => 1, 'b' => 1, 'c' => 1, 'd' => 1, 'e' => 1, 'f' => 1, 'g' => 1],
                ['a' => 15, 'b' => 15, 'c' => 14, 'd' => 14, 'e' => 14, 'f' => 14, 'g' => 14],
            ],
        ];
    }

    #[DataProvider('kasus')]
    public function test_persen_bulat(array $angka, array $diharapkan): void
    {
        $hasil = DashboardService::persenBulat($angka);

        $this->assertSame($diharapkan, $hasil);

        if (array_sum($angka) > 0) {
            $this->assertSame(100, array_sum($hasil), 'Persen harus berjumlah 100');
        }
    }
}
