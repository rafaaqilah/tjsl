<?php

namespace Database\Seeders;

use App\Models\Kolektibilitas;
use App\Models\User;
use App\Services\KolektibilitasService;
use App\Services\SuratTagihService;
use Illuminate\Database\Seeder;

/**
 * Snapshot kolektibilitas Januari s.d. November 2026 (kriteria ILUSTRASI di config/tjsl.php),
 * lalu satu surat tagih untuk PK5108 yang masuk kelompok tindakan "Surat Peringatan".
 */
class KolektibilitasSeeder extends Seeder
{
    public function run(KolektibilitasService $kolektibilitas, SuratTagihService $suratTagih): void
    {
        for ($bulan = 1; $bulan <= 11; $bulan++) {
            $kolektibilitas->hitungPeriode(2026, $bulan);
        }

        $ops = User::where('username', 'ops01')->firstOrFail();

        $posisiTedi = Kolektibilitas::query()
            ->where('no_kontrak', 'PK5108')
            ->periode(2026, 11)
            ->firstOrFail();

        if ($posisiTedi->tindakan_penagihan === 'Surat Peringatan' && $posisiTedi->suratTagih()->doesntExist()) {
            $suratTagih->terbitkan($posisiTedi, 'ILUS/ST/2026/001', '2026-12-01', $ops);
        }
    }
}
