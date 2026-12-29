<?php

namespace Tests\Unit;

use App\Services\JournalValidationService;
use PHPUnit\Framework\TestCase;

class JournalValidationServiceTest extends TestCase
{
    private JournalValidationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new JournalValidationService();
    }

    public function test_input_jurnal_valid(): void
    {
        $this->assertTrue($this->service->isValid(1, 'Hari ini terasa lebih tenang.'));
        $this->assertTrue($this->service->isValid(3, 'Cukup baik, bisa fokus kuliah.'));
        $this->assertTrue($this->service->isValid(5, 'Sangat senang karena tugas selesai!'));
    }

    public function test_mood_di_luar_rentang_tidak_valid(): void
    {
        $this->assertFalse($this->service->isMoodValid(0));
        $this->assertFalse($this->service->isMoodValid(6));
        $this->assertFalse($this->service->isMoodValid(-1));
        $this->assertFalse($this->service->isValid(99, 'Isi jurnal ada tapi mood invalid.'));
    }

    public function test_mood_bukan_integer_tidak_valid(): void
    {
        $this->assertFalse($this->service->isMoodValid('3'));
        $this->assertFalse($this->service->isMoodValid(null));
    }

    public function test_isi_jurnal_kosong_tidak_valid(): void
    {
        $this->assertFalse($this->service->isContentValid(''));
        $this->assertFalse($this->service->isContentValid('     '));
        $this->assertFalse($this->service->isContentValid(null));
        $this->assertFalse($this->service->isValid(2, '   '));
    }

    public function test_isi_jurnal_melebihi_batas_karakter_tidak_valid(): void
    {
        $panjang = str_repeat('a', 5001);
        $this->assertFalse($this->service->isContentValid($panjang));
    }
}