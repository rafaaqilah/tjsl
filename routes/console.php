<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sekali jalan untuk data lama: status kontrak yang sudah terbayar penuh menjadi Lunas.
// Jalankan: php artisan tjsl:perbarui-status
Artisan::command('tjsl:perbarui-status', function () {
    $hasil = ['Lunas' => 0, 'Aktif' => 0];
    \App\Models\Kontrak::query()->whereIn('status', ['Aktif', 'Lunas'])->orderBy('no_kontrak')->each(function ($kontrak) use (&$hasil) {
        $lama = $kontrak->status;
        $baru = \App\Support\Fungsi::perbaruiStatusLunas($kontrak);
        if ($baru !== $lama) {
            $hasil[$baru]++;
            $this->line("  {$kontrak->no_kontrak} {$kontrak->nama_mitra}: {$lama} → {$baru}");
        }
    });
    $this->info("Selesai. Menjadi Lunas: {$hasil['Lunas']}, kembali Aktif: {$hasil['Aktif']}.");
})->purpose('Perbarui status kontrak Aktif/Lunas sesuai pembayaran');
