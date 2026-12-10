<?php

namespace Database\Seeders;

use App\Models\Coa;
use App\Models\SaldoAwal;
use Illuminate\Database\Seeder;

/**
 * Saldo awal periode 2026-01 (ILUSTRASI). Saldo awal nyata berasal dari migrasi
 * MS Access/Excel (PRD DEP-04). Total saldo debet = total saldo kredit.
 */
class SaldoAwalSeeder extends Seeder
{
    public function run(): void
    {
        $periode = '2026-01';

        $saldo = [
            '1-102' => '150000000.00',
            '3-101' => '150000000.00',
        ];

        foreach (Coa::query()->pluck('kode_rekening') as $kode) {
            SaldoAwal::updateOrCreate(
                ['kode_rekening' => $kode, 'periode' => $periode],
                ['saldo' => $saldo[$kode] ?? '0.00'],
            );
        }
    }
}
