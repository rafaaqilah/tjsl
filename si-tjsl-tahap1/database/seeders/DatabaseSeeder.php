<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seluruh data di seeder ini adalah DATA ILUSTRASI untuk pengembangan dan demo,
 * bukan data Unit TJSL PT INTI. Nama mitra dan nomor kontrak diambil dari permintaan
 * pengguna; seluruh nominal, alamat, nomor VA, nomor rekening, dan kode COA adalah ilustrasi.
 *
 * Urutan penting: role -> pengguna -> COA -> saldo awal -> mitra & kontrak (+ penyaluran,
 * jurnal, jadwal) -> angsuran (lewat service verifikasi) -> kolektibilitas & surat tagih
 * -> kritik & saran.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PeranSeeder::class,
            PenggunaInternalSeeder::class,
            CoaSeeder::class,
            SaldoAwalSeeder::class,
            MitraBinaanSeeder::class,
            TransaksiAngsuranSeeder::class,
            KolektibilitasSeeder::class,
            KritikSaranSeeder::class,
        ]);
    }
}
