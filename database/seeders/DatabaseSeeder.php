<?php

namespace Database\Seeders;

use App\Models\Akun;
use App\Models\Jaminan;
use App\Models\Konfirmasi;
use App\Models\Kontrak;
use App\Models\Penagihan;
use App\Models\KritikSaran;
use App\Models\Proposal;
use App\Models\Survei;
use App\Models\User;
use App\Support\Fungsi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Data contoh ILUSTRASI. Nama, nomor kontrak, dan angka di sini BUKAN data Unit TJSL.
 * Nama akun mengikuti Laporan Manajemen Program TJSL Mei 2023, kodenya ilustrasi.
 * Tanggal dibuat relatif terhadap hari ini supaya kolektibilitas selalu bervariasi.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $sandi = Hash::make((string) env('SEED_PASSWORD', 'Ilustrasi#2026'));

        // 1. Pengguna Tim TJSL
        $petugas = [];
        foreach ([
            ['ops01', 'Staf Operasional (Ilustrasi)', User::OPERASIONAL],
            ['akt01', 'Staf Akuntansi (Ilustrasi)', User::AKUNTANSI],
            ['manager01', 'Manager TJSL (Ilustrasi)', User::MANAGER],
            ['admin01', 'Admin (Ilustrasi)', User::ADMIN],
        ] as [$username, $nama, $peran]) {
            $petugas[$username] = User::create([
                'nama' => $nama, 'username' => $username, 'password' => $sandi, 'peran' => $peran,
                'aktif' => true, 'harus_ganti_password' => true,
            ]);
        }
        $akt = $petugas['akt01'];
        $ops = $petugas['ops01'];

        // 2. Daftar akun (nama sesuai laporan manajemen, kode ILUSTRASI)
        foreach ([
            ['1-101', 'Kas', 'Aset Lancar', 'D', true],
            ['1-102', 'Bank Mandiri', 'Aset Lancar', 'D', true],
            ['1-103', 'Bank BRI', 'Aset Lancar', 'D', true],
            ['1-201', 'Piutang Pinjaman Mitra Binaan', 'Aset Lancar', 'D', false],
            ['1-202', 'Alokasi Penyisihan Piutang Pinjaman Mitra Binaan', 'Aset Lancar', 'K', false],
            ['1-301', 'Inventaris dan Peralatan', 'Aset Tetap', 'D', false],
            ['1-302', 'Akumulasi Penyusutan Inventaris dan Peralatan', 'Aset Tetap', 'K', false],
            ['1-401', 'Piutang Bermasalah', 'Aset Lain-lain', 'D', false],
            ['1-402', 'Alokasi Penyisihan Piutang Bermasalah', 'Aset Lain-lain', 'K', false],
            ['2-101', 'Kelebihan Pembayaran Angsuran', 'Liabilitas Jangka Pendek', 'K', false],
            ['2-102', 'Angsuran Belum Teridentifikasi', 'Liabilitas Jangka Pendek', 'K', false],
            ['2-201', 'Kewajiban Jangka Panjang', 'Liabilitas Jangka Panjang', 'K', false],
            ['3-101', 'Aset Neto Terikat', 'Aset Neto', 'K', false],
            ['3-102', 'Aset Neto Tidak Terikat', 'Aset Neto', 'K', false],
            ['4-101', 'Jasa Administrasi Pinjaman', 'Pendapatan', 'K', false],
            ['4-102', 'Pendapatan Bunga / Jasa Giro', 'Pendapatan', 'K', false],
            ['4-103', 'Pendapatan Lain-lain', 'Pendapatan', 'K', false],
            ['5-101', 'Dana Pembinaan Kemitraan', 'Beban', 'D', false],
            ['5-102', 'Dana Bina Lingkungan', 'Beban', 'D', false],
            ['5-103', 'Beban Administrasi dan Umum', 'Beban', 'D', false],
            ['5-104', 'Beban Penyusutan Aktiva Tetap', 'Beban', 'D', false],
            ['5-105', 'Beban Pemeliharaan', 'Beban', 'D', false],
            ['5-106', 'Beban Penyisihan Piutang', 'Beban', 'D', false],
            ['5-107', 'Beban dan Pengeluaran Lainnya', 'Beban', 'D', false],
        ] as [$kode, $nama, $golongan, $posisi, $kas]) {
            Akun::create(compact('kode', 'nama', 'golongan', 'posisi', 'kas') + ['aktif' => true]);
        }

        $hariIni = now()->startOfDay();
        $awal = $hariIni->copy()->subMonths(24)->startOfYear()->toDateString();

        // 3. Saldo awal dana program (ILUSTRASI)
        Fungsi::simpanJurnal(
            ['tanggal' => $awal, 'jenis' => 'Saldo Awal', 'keterangan' => 'Saldo awal dana program PUMK (ILUSTRASI)', 'otomatis' => false],
            [['1-101', Fungsi::sen(5_000_000), 0], ['1-102', Fungsi::sen(50_000_000), 0], ['1-103', Fungsi::sen(500_000_000), 0], ['3-102', 0, Fungsi::sen(555_000_000)]],
            $akt,
        );

        // 4. Kontrak Mitra Binaan: [no, nama, usaha, provinsi, kabupaten, sektor, pinjaman, lama, mulai cicil (bulan lalu), angsuran dibayar]
        $daftar = [
            ['6001', 'Ani Lestari', 'Warung Sembako Ani', 'Banten', 'Kab. Serang', 'Perdagangan', 50_000_000, 24, 12, 12],
            ['6002', 'Budi Santoso', 'Bengkel Budi', 'Banten', 'Kota Cilegon', 'Jasa', 30_000_000, 12, 8, 6],
            ['6003', 'Citra Dewi', 'Konveksi Citra', 'Jawa Barat', 'Kota Bandung', 'Industri', 75_000_000, 24, 14, 14],
            ['6004', 'Dedi Kurnia', 'Ternak Domba Dedi', 'Jawa Barat', 'Kab. Garut', 'Peternakan', 40_000_000, 24, 13, 5],
            ['6005', 'Eka Saputra', 'Tani Sayur Eka', 'Jawa Barat', 'Kab. Sumedang', 'Pertanian', 25_000_000, 18, 16, 4],
            ['6006', 'Fitri Handayani', 'Kolam Lele Fitri', 'Jawa Barat', 'Kota Cimahi', 'Perikanan', 60_000_000, 24, 6, 6],
            ['6007', 'Gilang Ramadhan', 'Toko Gilang', 'Jawa Tengah', 'Kab. Brebes', 'Perdagangan', 45_000_000, 24, 10, 9],
            ['6008', 'Hana Pertiwi', 'Salon Hana', 'Jawa Tengah', 'Kota Semarang', 'Jasa', 100_000_000, 36, 5, 3],
            ['6009', 'Indra Wijaya', 'Mebel Indra', 'Jawa Tengah', 'Kab. Banyumas', 'Industri', 36_000_000, 12, 13, 12],
            ['6010', 'Joko Susilo', 'Kebun Kopi Joko', 'Jawa Tengah', 'Kab. Cilacap', 'Perkebunan', 20_000_000, 12, 3, 3],
        ];

        foreach ($daftar as [$no, $nama, $usaha, $provinsi, $kabupaten, $sektor, $pinjaman, $lama, $bulanLalu, $dibayar]) {
            $mulaiCicil = $hariIni->copy()->subMonthsNoOverflow($bulanLalu)->addDays(5);
            $kontrak = $this->buatKontrak($no, $nama, $usaha, $provinsi, $kabupaten, $sektor, $pinjaman, $lama, $mulaiCicil);
            Fungsi::salurkan($kontrak, ['tanggal' => $mulaiCicil->copy()->subMonth()->toDateString(), 'rekening_sumber' => '1-103',
                'bank_tujuan' => 'BRI', 'atas_nama' => $nama, 'no_referensi' => 'ILUSTRASI-TRF-'.$no], $akt);

            foreach (Fungsi::jadwal($kontrak) as $angsuran) {
                if ($angsuran['ke'] > $dibayar || $angsuran['jatuh_tempo']->gt($hariIni)) {
                    break;
                }
                $tanggalBayar = $angsuran['jatuh_tempo']->copy()->addDays($angsuran['ke'] % 3);
                if ($tanggalBayar->gt($hariIni)) {
                    $tanggalBayar = $hariIni->copy();
                }
                Fungsi::catatCicilan($kontrak, $tanggalBayar->toDateString(), $angsuran['pokok'] + $angsuran['jasa'], '1-103',
                    null, "seed:{$no}:{$angsuran['ke']}", $ops);
            }

            Jaminan::create([
                'no_kontrak' => $no, 'jenis' => 'BPKB Motor', 'nomor_dokumen' => 'ILUSTRASI-'.$no,
                'atas_nama' => $nama, 'nilai_taksiran' => Fungsi::desimal(Fungsi::sen($pinjaman)),
                'tanggal_terima' => $mulaiCicil->copy()->subMonth()->toDateString(),
            ]);
        }

        // 5. Kontrak lama hasil migrasi: saldo awal piutang lewat jurnal Saldo Awal
        $lama = $this->buatKontrak('5990', 'Kurniasih', 'Kerajinan Bambu Kurnia', 'Jawa Barat', 'Kab. Tasikmalaya', 'Industri',
            30_000_000, 36, Carbon::parse($awal)->subMonths(30));
        $lama->update(['jasa_dibayar_awal' => '2000000.00', 'catatan' => 'Migrasi dari data lama (ILUSTRASI)']);
        Fungsi::simpanJurnal(
            ['tanggal' => $awal, 'jenis' => 'Saldo Awal', 'no_kontrak' => '5990', 'keterangan' => 'Saldo awal piutang kontrak 5990 (ILUSTRASI)'],
            [['1-201', Fungsi::sen(18_000_000), 0], ['3-102', 0, Fungsi::sen(18_000_000)]],
            $akt,
        );

        // 6. Proposal, survei, dan kontrak yang belum disalurkan
        $proposalKontrak = Proposal::create([
            'nomor' => 'PRP-'.$hariIni->year.'-001', 'tanggal' => $hariIni->copy()->subDays(40)->toDateString(),
            'nama' => 'Kartika Sari', 'nama_usaha' => 'Kopi Kartika', 'provinsi' => 'Banten', 'kabupaten' => 'Kab. Pandeglang',
            'sektor' => 'Perkebunan', 'jenis' => 'Baru', 'nilai_pengajuan' => '50000000.00', 'status' => 'Dikontrakkan',
            'dinilai_oleh' => $petugas['manager01']->id,
        ]);
        Survei::create(['id_proposal' => $proposalKontrak->id, 'tanggal' => $hariIni->copy()->subDays(30)->toDateString(),
            'petugas' => 'Staf Operasional (Ilustrasi)', 'omzet_bulanan' => '15000000.00', 'rekomendasi' => 'Layak',
            'nilai_rekomendasi' => '50000000.00', 'catatan' => 'Usaha berjalan baik (ILUSTRASI).']);
        $baru = $this->buatKontrak('6011', 'Kartika Sari', 'Kopi Kartika', 'Banten', 'Kab. Pandeglang', 'Perkebunan',
            50_000_000, 24, $hariIni->copy()->addMonth()->startOfMonth()->addDays(9));
        $baru->update(['id_proposal' => $proposalKontrak->id, 'tanggal_kontrak' => $hariIni->toDateString()]);

        $disurvei = Proposal::create([
            'nomor' => 'PRP-'.$hariIni->year.'-002', 'tanggal' => $hariIni->copy()->subDays(20)->toDateString(),
            'nama' => 'Lukman Hakim', 'nama_usaha' => 'Percetakan Lukman', 'provinsi' => 'Jawa Barat', 'kabupaten' => 'Kab. Bandung',
            'sektor' => 'Industri', 'jenis' => 'Lanjutan', 'nilai_pengajuan' => '40000000.00', 'status' => 'Disurvei',
        ]);
        Survei::create(['id_proposal' => $disurvei->id, 'tanggal' => $hariIni->copy()->subDays(7)->toDateString(),
            'petugas' => 'Staf Operasional (Ilustrasi)', 'omzet_bulanan' => '12000000.00', 'rekomendasi' => 'Layak',
            'nilai_rekomendasi' => '35000000.00', 'catatan' => 'ILUSTRASI']);
        Proposal::create([
            'nomor' => 'PRP-'.$hariIni->year.'-003', 'tanggal' => $hariIni->copy()->subDays(3)->toDateString(),
            'nama' => 'Maya Anggraini', 'nama_usaha' => 'Katering Maya', 'provinsi' => 'Jawa Tengah', 'kabupaten' => 'Kota Tegal',
            'sektor' => 'Jasa', 'jenis' => 'Baru', 'nilai_pengajuan' => '30000000.00', 'status' => 'Diajukan',
        ]);

        // 7. Jurnal manual contoh: pendapatan jasa giro dan beban administrasi bank
        foreach ([3, 2, 1] as $bulanLalu) {
            $tanggal = $hariIni->copy()->subMonthsNoOverflow($bulanLalu)->endOfMonth()->toDateString();
            Fungsi::simpanJurnal(['tanggal' => $tanggal, 'jenis' => 'Pendapatan', 'keterangan' => 'Jasa giro Bank BRI (ILUSTRASI)', 'referensi' => "seed:giro:{$bulanLalu}"],
                [['1-103', Fungsi::sen(350_000), 0], ['4-102', 0, Fungsi::sen(350_000)]], $akt);
            Fungsi::simpanJurnal(['tanggal' => $tanggal, 'jenis' => 'Beban', 'keterangan' => 'Biaya administrasi bank (ILUSTRASI)', 'referensi' => "seed:adm:{$bulanLalu}"],
                [['5-103', Fungsi::sen(75_000), 0], ['1-103', 0, Fungsi::sen(75_000)]], $akt);
        }

        // 8. Penyisihan piutang (ILUSTRASI) dan catatan penagihan
        Fungsi::simpanPenyisihan($hariIni->copy()->subMonthNoOverflow()->endOfMonth()->toDateString(),
            ['Industri' => Fungsi::sen(1_200_000), 'Pertanian' => Fungsi::sen(1_500_000), 'Jasa' => Fungsi::sen(800_000)], $akt);
        foreach ([['6005', 'WhatsApp', 40, 'Belum dibalas'], ['6005', 'Telepon', 12, 'Mitra janji bayar akhir bulan'], ['6004', 'WhatsApp', 5, 'Dibaca, belum dibalas'], ['6002', 'WhatsApp', 2, 'Akan transfer minggu ini']] as [$no, $cara, $hariLalu, $hasil]) {
            $posisi = Fungsi::posisi(Kontrak::find($no), $hariIni->copy()->subDays($hariLalu)->toDateString());
            Penagihan::create(['no_kontrak' => $no, 'tanggal' => $hariIni->copy()->subDays($hariLalu)->toDateString(), 'cara' => $cara,
                'tunggakan' => Fungsi::desimal($posisi['tunggakan']), 'telat' => $posisi['telat'], 'kolektibilitas' => $posisi['kolektibilitas'],
                'hasil' => $hasil.' (ILUSTRASI)', 'dibuat_oleh' => $ops->id]);
        }
        $posisi = Fungsi::posisi(Kontrak::find('6005'), $hariIni->copy()->subDays(30)->toDateString());
        Penagihan::create(['no_kontrak' => '6005', 'tanggal' => $hariIni->copy()->subDays(30)->toDateString(), 'cara' => 'Surat',
            'nomor_surat' => 'ST-'.$hariIni->copy()->subDays(30)->format('Y/m').'/001', 'surat_ke' => 1,
            'tunggakan' => Fungsi::desimal($posisi['tunggakan']), 'telat' => $posisi['telat'], 'kolektibilitas' => $posisi['kolektibilitas'], 'dibuat_oleh' => $ops->id]);

        // 9. Akun Mitra, konfirmasi menunggu verifikasi, kritik & saran
        foreach (['6001', '6002', '6004'] as $no) {
            $kontrak = Kontrak::find($no);
            $mitra = User::create(['nama' => $kontrak->nama_mitra, 'username' => $no, 'password' => $sandi, 'peran' => User::MITRA,
                'no_kontrak' => $no, 'aktif' => true, 'harus_ganti_password' => true]);
            if ($no === '6002') {
                Storage::disk(config('tjsl.bukti.disk'))->put('contoh-bukti-6002.png', base64_decode(
                    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII='));
                Konfirmasi::create(['id_user' => $mitra->id, 'angsuran_ke' => 7, 'bank_pengirim' => 'BRI', 'catatan' => 'Transfer angsuran (ILUSTRASI)', 'tanggal_bayar' => $hariIni->copy()->subDay()->toDateString(),
                    'jumlah' => $kontrak->angsuran_bulanan, 'nama_pengirim' => $kontrak->nama_mitra,
                    'file_bukti' => 'contoh-bukti-6002.png', 'status' => 'Menunggu', 'token' => (string) Str::uuid()]);
            }
            if ($no === '6001') {
                KritikSaran::create(['id_user' => $mitra->id, 'isi' => 'Mohon info jadwal pelatihan pemasaran online (ILUSTRASI).', 'status' => 'Baru']);
            }
        }
    }

    private function buatKontrak(string $no, string $nama, string $usaha, string $provinsi, string $kabupaten, string $sektor, int $pinjaman, int $lama, Carbon $mulaiCicil): Kontrak
    {
        $pinjamanSen = Fungsi::sen($pinjaman);
        $jasa = Fungsi::hitungJasa($pinjamanSen, 6, $lama);

        return Kontrak::create([
            'no_kontrak' => $no, 'nama_mitra' => $nama, 'nama_usaha' => $usaha.' (Ilustrasi)',
            'no_telp' => '0800-0000-'.$no, 'alamat' => 'Alamat ilustrasi, '.$kabupaten,
            'provinsi' => $provinsi, 'kabupaten' => $kabupaten, 'sektor' => $sektor,
            'tanggal_kontrak' => $mulaiCicil->copy()->subMonth()->toDateString(),
            'mulai_cicil' => $mulaiCicil->toDateString(),
            'lama_bulan' => $lama,
            'pinjaman' => Fungsi::desimal($pinjamanSen),
            'persen_jasa' => '6.00',
            'jasa' => Fungsi::desimal($jasa),
            'angsuran_bulanan' => Fungsi::desimal(Fungsi::angsuranBulanan($pinjamanSen, $jasa, $lama)),
            'no_briva' => '88888'.str_pad($no, 8, '0', STR_PAD_LEFT),
            'status' => 'Aktif',
        ]);
    }
}
