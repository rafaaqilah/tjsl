<?php

namespace Tests\Unit;

use App\Support\Fungsi;
use PHPUnit\Framework\TestCase;

class FungsiUangTest extends TestCase
{
    public function test_baca_berbagai_format_angka(): void
    {
        $this->assertSame(150000000, Fungsi::sen('1.500.000'));
        $this->assertSame(150000000, Fungsi::sen('1500000.00'));
        $this->assertSame(150000050, Fungsi::sen('1.500.000,50'));
        $this->assertSame(150000000, Fungsi::sen('Rp 1.500.000'));
        $this->assertSame(-1000, Fungsi::sen('-10'));
        $this->assertSame('1500000.00', Fungsi::desimal(150000000));
        $this->assertSame('1.500.000', Fungsi::angka(150000000));
        $this->assertSame('Rp1.500.000,50', Fungsi::rupiah(150000050));
    }

    public function test_jasa_dan_angsuran_bulanan(): void
    {
        $this->assertSame(Fungsi::sen(720000), Fungsi::hitungJasa(Fungsi::sen(12000000), 6, 12));
        $this->assertSame(Fungsi::sen(1060000), Fungsi::angsuranBulanan(Fungsi::sen(12000000), Fungsi::sen(720000), 12));
    }
}
