<?php

namespace Database\Seeders;

use App\Models\Coa;
use Illuminate\Database\Seeder;

/**
 * Bagan akun ILUSTRASI. Daftar COA resmi Unit TJSL belum dilampirkan (PRD DEP-03),
 * sehingga kode dan nama di bawah hanya contoh minimum agar jurnal otomatis bisa diuji.
 * Ganti seluruh baris ini dengan COA resmi dan sesuaikan config/tjsl.php bagian 'coa'.
 */
class CoaSeeder extends Seeder
{
    public function run(): void
    {
        $catatan = 'ILUSTRASI - ganti dengan COA resmi Unit TJSL';

        $akun = [
            ['1-101', 'Kas', 'Aset', 'D', true, 'Operasi'],
            ['1-102', 'Bank Penyaluran PUMK', 'Aset', 'D', true, 'Operasi'],
            ['1-103', 'Bank Virtual Account PUMK', 'Aset', 'D', true, 'Operasi'],
            ['1-201', 'Piutang Mitra Binaan', 'Aset', 'D', false, null],
            ['2-101', 'Titipan Lebih Bayar Mitra Binaan', 'Liabilitas', 'K', false, null],
            ['3-101', 'Aset Neto Tanpa Pembatasan dari Pemberi Sumber Daya', 'Aset Neto', 'K', false, null],
            ['4-101', 'Pendapatan Jasa Pinjaman Mitra Binaan', 'Pendapatan', 'K', false, null],
            ['4-102', 'Pendapatan Jasa Giro', 'Pendapatan', 'K', false, null],
            ['5-101', 'Beban Administrasi Bank', 'Beban', 'D', false, null],
        ];

        foreach ($akun as [$kode, $nama, $kelompok, $normal, $kas, $aktivitas]) {
            Coa::updateOrCreate(
                ['kode_rekening' => $kode],
                [
                    'nama_rekening' => $nama,
                    'kelompok_akun' => $kelompok,
                    'saldo_normal' => $normal,
                    'is_kas_setara_kas' => $kas,
                    'aktivitas_arus_kas' => $aktivitas,
                    'aktif' => true,
                    'catatan' => $catatan,
                ],
            );
        }
    }
}
