<?php

namespace Database\Seeders;

use App\Models\Jaminan;
use App\Models\Konfirmasi;
use App\Models\Kontrak;
use App\Models\KritikSaran;
use App\Models\Penagihan;
use App\Models\Proposal;
use App\Models\Survei;
use App\Models\User;
use App\Support\Fungsi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * DATA DUMMY (ILUSTRASI) untuk melihat setiap kondisi/status di sistem.
 * Semua data dibuat lewat alur yang sama dengan pengguna: proposal → survei → kontrak →
 * jaminan → penyaluran (dijurnal) → cicilan (dijurnal), sehingga kartu piutang, kolektibilitas,
 * jurnal, dan laporan ikut konsisten. Nomor kontrak diawali "CTH-" agar mudah dikenali.
 *
 * Jalankan (TIDAK menghapus data lain):  php artisan db:seed --class=DataContohSeeder
 *
 * Kondisi yang dibuat:
 *  Proposal  : Menunggu Survei · Sudah Disurvei (menunggu keputusan) · Diterima (belum kontrak) · Ditolak · Diterima + kontrak
 *  Kontrak   : Aktif-Lancar, Aktif-Kurang Lancar, Aktif-Diragukan, Aktif-Macet, Lunas (normal), Lunas (dipercepat),
 *              Belum disalurkan, Macet lama (berhenti bayar)
 *  Jaminan   : Disimpan, Dikembalikan · Akun mitra: Aktif, Nonaktif
 *  Konfirmasi: Menunggu, Diterima, Ditolak · Kritik & saran: Baru, Ditanggapi · Penagihan + surat tagih
 */
class DataContohSeeder extends Seeder
{
    private Carbon $hariIni;

    private ?User $ops;

    public function run(): void
    {
        if (Kontrak::query()->where('no_kontrak', 'like', 'CTH-%')->exists()) {
            $this->command?->warn('Data dummy CTH- sudah ada. Tidak ada yang ditambahkan.');

            return;
        }

        $this->hariIni = now()->startOfDay();
        $this->ops = User::query()->where('peran', User::OPERASIONAL)->orderBy('id')->first();
        $rekening = config('tjsl.bank_utama');
        $sandi = Hash::make((string) env('SEED_PASSWORD', 'Ilustrasi#2026'));

        DB::transaction(function () use ($rekening, $sandi) {
            // ---------------------------------------------------------- PROPOSAL TANPA KONTRAK
            $this->proposal('Rina Marlina', 'Kue Basah Rina', 'Banten', 'Kota Serang', 'Perdagangan', 15_000_000, 5, 'Diajukan');
            $disurvei = $this->proposal('Sigit Pranoto', 'Las Sigit', 'Jawa Tengah', 'Kab. Tegal', 'Jasa', 35_000_000, 12, 'Diajukan');
            $this->survei($disurvei, 4, 'Layak', 30_000_000, 'Usaha ramai, alat las milik sendiri (ILUSTRASI).'); // menunggu keputusan Manager
            $layak = $this->proposal('Tuti Alawiyah', 'Tenun Tuti', 'Jawa Barat', 'Kab. Majalengka', 'Industri', 45_000_000, 25, 'Diajukan');
            $this->survei($layak, 15, 'Layak', 40_000_000, 'Usaha berjalan, pembukuan sederhana tersedia (ILUSTRASI).');
            $this->putuskan($layak, 10, 'Diterima', 40_000_000, 'Disetujui Manager sesuai saran survei (ILUSTRASI).'); // belum dibuat kontrak
            $tolak = $this->proposal('Umar Faruq', 'Ojek Umar', 'Jawa Tengah', 'Kab. Pekalongan', 'Jasa', 45_000_000, 30, 'Diajukan');
            $this->survei($tolak, 20, 'Tidak Layak', null, 'Usaha belum berjalan 1 tahun dan tidak ada agunan (ILUSTRASI).');
            $this->putuskan($tolak, 18, 'Ditolak', null, 'Ditolak Manager: usaha belum berjalan 1 tahun (ILUSTRASI).');

            // ---------------------------------------------------------- KONTRAK + MITRA BINAAN
            // [no, nama, usaha, provinsi, kabupaten, sektor, pinjaman, lama, mulai cicil (bulan lalu), skenario]
            $daftar = [
                ['CTH-01', 'Agus Setiawan', 'Warung Kopi Agus', 'Banten', 'Kab. Serang', 'Perdagangan', 30_000_000, 24, 8, 'lancar'],
                ['CTH-02', 'Bella Kurniasih', 'Jahit Bella', 'Jawa Barat', 'Kota Bandung', 'Industri', 25_000_000, 24, 10, 'kurang'],
                ['CTH-03', 'Cahyo Nugroho', 'Ternak Ayam Cahyo', 'Jawa Tengah', 'Kab. Banyumas', 'Peternakan', 40_000_000, 24, 14, 'ragu'],
                ['CTH-04', 'Dewi Sartika', 'Sayur Organik Dewi', 'Jawa Barat', 'Kab. Garut', 'Pertanian', 20_000_000, 24, 18, 'macet'],
                ['CTH-05', 'Eko Prasetyo', 'Bengkel Eko', 'Banten', 'Kota Cilegon', 'Jasa', 12_000_000, 12, 14, 'lunas'],
                ['CTH-06', 'Fajar Hidayat', 'Kerupuk Fajar', 'Jawa Tengah', 'Kab. Brebes', 'Industri', 24_000_000, 24, 10, 'lunas_cepat'],
                ['CTH-07', 'Gita Permata', 'Batik Gita', 'Jawa Tengah', 'Kota Surakarta', 'Industri', 35_000_000, 24, -1, 'belum_salur'],
                ['CTH-08', 'Hendra Gunawan', 'Toko Kelontong Hendra', 'Jawa Barat', 'Kab. Cianjur', 'Perdagangan', 15_000_000, 12, 30, 'macet_lama'],
            ];

            foreach ($daftar as [$no, $nama, $usaha, $provinsi, $kabupaten, $sektor, $pinjaman, $lama, $bulanLalu, $skenario]) {
                $mulaiCicil = $this->hariIni->copy()->subMonthsNoOverflow($bulanLalu)->addDays(5);
                $tanggalKontrak = $mulaiCicil->copy()->subMonth();
                if ($tanggalKontrak->gt($this->hariIni)) {
                    $tanggalKontrak = $this->hariIni->copy();
                }

                // Proposal → survei Layak → kontrak (proposal menjadi Dikontrakkan)
                $p = $this->proposal($nama, $usaha, $provinsi, $kabupaten, $sektor, $pinjaman, (int) abs($this->hariIni->diffInDays($tanggalKontrak)) + 30, 'Diajukan');
                $this->survei($p, (int) abs($this->hariIni->diffInDays($tanggalKontrak)) + 14, 'Layak', $pinjaman, 'Usaha layak dibiayai (ILUSTRASI).');
                $this->putuskan($p, (int) abs($this->hariIni->diffInDays($tanggalKontrak)) + 7, 'Diterima', $pinjaman, 'Disetujui Manager (ILUSTRASI).');
                $kontrak = $this->kontrak($p, $no, $nama, $usaha, $provinsi, $kabupaten, $sektor, $pinjaman, $lama, $tanggalKontrak, $mulaiCicil);

                // Jaminan
                Jaminan::create([
                    'no_kontrak' => $no, 'jenis' => $pinjaman >= 30_000_000 ? 'BPKB Mobil' : 'BPKB Motor', 'nomor_dokumen' => 'CTH-JMN-'.substr($no, 4),
                    'atas_nama' => $nama, 'nilai_taksiran' => Fungsi::desimal(Fungsi::sen($pinjaman)),
                    'tanggal_terima' => $tanggalKontrak->toDateString(), 'keterangan' => 'ILUSTRASI',
                    'tempat_simpan' => 'Lemari arsip TJSL, rak '.substr($no, 4), 'alamat_jaminan' => 'Alamat ilustrasi, '.$kabupaten,
                ]);

                if ($skenario === 'belum_salur') {
                    continue; // kontrak baru, dana belum ditransfer
                }

                // Penyaluran dana (otomatis dijurnal), dengan contoh bukti transfer
                $bukti = 'penyaluran/contoh-'.strtolower($no).'.png';
                Storage::disk(config('tjsl.bukti.disk'))->put($bukti, base64_decode(
                    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII='));
                Fungsi::salurkan($kontrak, [
                    'tanggal' => $tanggalKontrak->toDateString(), 'rekening_sumber' => $rekening, 'bank_tujuan' => 'BRI',
                    'no_rekening_tujuan' => '0000-01-'.substr($no, 4).'-ILUSTRASI', 'atas_nama' => $nama,
                    'no_referensi' => 'CTH-TRF-'.substr($no, 4), 'file_bukti' => $bukti, 'keterangan' => 'Data dummy (ILUSTRASI)',
                ], $this->ops);

                // Cicilan sesuai skenario. Batas: angsuran dengan jatuh tempo <= tanggal ini dibayar.
                $batas = match ($skenario) {
                    'lancar' => $this->hariIni->copy(),                 // tidak ada tunggakan
                    'kurang' => $this->hariIni->copy()->subDays(90),    // telat 60–90 hari  → Kurang Lancar
                    'ragu' => $this->hariIni->copy()->subDays(220),     // telat 190–220 hari → Diragukan
                    'macet' => $this->hariIni->copy()->subDays(330),    // telat 300–330 hari → Macet
                    default => $this->hariIni->copy(),
                };
                $jadwal = Fungsi::jadwal($kontrak);
                foreach ($jadwal as $a) {
                    if (($skenario === 'lunas_cepat' && $a['ke'] > 6) || ($skenario === 'macet_lama' && $a['ke'] > 2)) {
                        break;
                    }
                    if ($a['jatuh_tempo']->gt($batas) && $skenario !== 'lunas') {
                        break;
                    }
                    $tanggalBayar = $a['jatuh_tempo']->copy()->addDays($a['ke'] % 3);
                    if ($tanggalBayar->gt($this->hariIni)) {
                        $tanggalBayar = $this->hariIni->copy();
                    }
                    Fungsi::catatCicilan($kontrak, $tanggalBayar->toDateString(), $a['pokok'] + $a['jasa'], $rekening,
                        null, "cth:{$no}:{$a['ke']}", $this->ops);
                }

                if ($skenario === 'lunas_cepat') {
                    // Pelunasan dipercepat: seluruh sisa pokok + jasa dibayar sekaligus
                    $tanggal = $jadwal[6]['jatuh_tempo']->copy()->addDays(3)->min($this->hariIni)->toDateString();
                    $sisa = Fungsi::posisi($kontrak, $tanggal)['saldo_jumlah'];
                    Fungsi::catatCicilan($kontrak, $tanggal, $sisa, $rekening, "Pelunasan dipercepat {$no} a.n. {$nama} (ILUSTRASI)", "cth:{$no}:lunas", $this->ops);
                }

                if (in_array($skenario, ['lunas', 'lunas_cepat'], true)) {
                    // Jaminan dikembalikan setelah lunas
                    Jaminan::query()->where('no_kontrak', $no)->update(['tanggal_kembali' => $this->hariIni->copy()->subDays(7)->toDateString()]);
                }

                Fungsi::perbaruiStatusLunas($kontrak);
            }

            // ---------------------------------------------------------- PENAGIHAN & SURAT TAGIH
            foreach ([['CTH-02', 'WhatsApp', 20, 'Mitra janji bayar minggu depan'], ['CTH-03', 'Telepon', 10, 'Tidak diangkat'], ['CTH-04', 'Kunjungan', 15, 'Usaha sepi, minta keringanan']] as [$no, $cara, $hariLalu, $hasil]) {
                $tanggal = $this->hariIni->copy()->subDays($hariLalu);
                $posisi = Fungsi::posisi(Kontrak::find($no), $tanggal->toDateString());
                Penagihan::create(['no_kontrak' => $no, 'tanggal' => $tanggal->toDateString(), 'cara' => $cara,
                    'tunggakan' => Fungsi::desimal($posisi['tunggakan']), 'telat' => $posisi['telat'], 'kolektibilitas' => $posisi['kolektibilitas'],
                    'hasil' => $hasil.' (ILUSTRASI)', 'janji_bayar' => $cara === 'WhatsApp' ? $this->hariIni->copy()->addDays(7)->toDateString() : null,
                    'dibuat_oleh' => $this->ops?->id]);
            }
            $tanggal = $this->hariIni->copy()->subDays(5);
            $posisi = Fungsi::posisi(Kontrak::find('CTH-04'), $tanggal->toDateString());
            Penagihan::create(['no_kontrak' => 'CTH-04', 'tanggal' => $tanggal->toDateString(), 'cara' => 'Surat',
                'nomor_surat' => 'ST-CTH/'.$tanggal->format('Y/m').'/001', 'surat_ke' => 1,
                'tunggakan' => Fungsi::desimal($posisi['tunggakan']), 'telat' => $posisi['telat'], 'kolektibilitas' => $posisi['kolektibilitas'],
                'dibuat_oleh' => $this->ops?->id]);

            // ---------------------------------------------------------- AKUN MITRA, KONFIRMASI, KRITIK
            $akun = [];
            foreach (['CTH-01' => true, 'CTH-02' => true, 'CTH-05' => false] as $no => $aktif) {
                $k = Kontrak::find($no);
                $akun[$no] = User::create(['nama' => $k->nama_mitra, 'username' => $no, 'password' => $sandi, 'peran' => User::MITRA,
                    'no_kontrak' => $no, 'aktif' => $aktif, 'harus_ganti_password' => true]);
            }

            $disk = Storage::disk(config('tjsl.bukti.disk'));
            $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=');
            $k1 = Kontrak::find('CTH-01');
            $jadwal1 = Fungsi::jadwal($k1);
            $keBerikut = collect($jadwal1)->first(fn ($a) => $a['jatuh_tempo']->gt($this->hariIni))['ke'] ?? count($jadwal1);

            // Menunggu verifikasi
            $disk->put('contoh-bukti-cth01-menunggu.png', $png);
            Konfirmasi::create(['id_user' => $akun['CTH-01']->id, 'angsuran_ke' => $keBerikut, 'bank_pengirim' => 'BRI',
                'tanggal_bayar' => $this->hariIni->toDateString(), 'jumlah' => $k1->angsuran_bulanan, 'nama_pengirim' => $k1->nama_mitra,
                'catatan' => 'Transfer angsuran (ILUSTRASI)', 'file_bukti' => 'contoh-bukti-cth01-menunggu.png', 'status' => 'Menunggu', 'token' => (string) Str::uuid()]);
            // Ditolak
            $disk->put('contoh-bukti-cth02-ditolak.png', $png);
            $k2 = Kontrak::find('CTH-02');
            Konfirmasi::create(['id_user' => $akun['CTH-02']->id, 'angsuran_ke' => 1, 'bank_pengirim' => 'BRI',
                'tanggal_bayar' => $this->hariIni->copy()->subDays(3)->toDateString(), 'jumlah' => $k2->angsuran_bulanan, 'nama_pengirim' => $k2->nama_mitra,
                'catatan' => 'ILUSTRASI', 'file_bukti' => 'contoh-bukti-cth02-ditolak.png', 'status' => 'Ditolak',
                'alasan_tolak' => 'Bukti transfer tidak terbaca, mohon unggah ulang (ILUSTRASI).', 'diverifikasi_oleh' => $this->ops?->id, 'token' => (string) Str::uuid()]);
            // Diterima: angsuran terakhir CTH-01 yang sudah dibayar ditautkan sebagai konfirmasi diterima
            $jurnalTerakhir = \App\Models\Jurnal::query()->where('no_kontrak', 'CTH-01')->where('jenis', 'Angsuran')->orderByDesc('tanggal')->first();
            if ($jurnalTerakhir) {
                $disk->put('contoh-bukti-cth01-diterima.png', $png);
                Konfirmasi::create(['id_user' => $akun['CTH-01']->id, 'angsuran_ke' => max(1, $keBerikut - 1), 'bank_pengirim' => 'BRI',
                    'tanggal_bayar' => $jurnalTerakhir->tanggal->toDateString(), 'jumlah' => $k1->angsuran_bulanan, 'nama_pengirim' => $k1->nama_mitra,
                    'catatan' => 'ILUSTRASI', 'file_bukti' => 'contoh-bukti-cth01-diterima.png', 'status' => 'Diterima',
                    'id_jurnal' => $jurnalTerakhir->id, 'diverifikasi_oleh' => $this->ops?->id, 'token' => (string) Str::uuid()]);
            }

            KritikSaran::create(['id_user' => $akun['CTH-01']->id, 'isi' => '[Pembayaran] Apakah bisa membayar dua angsuran sekaligus? (ILUSTRASI)', 'status' => 'Baru']);
            KritikSaran::create(['id_user' => $akun['CTH-02']->id, 'isi' => 'Terima kasih, portal mitra memudahkan cek tagihan (ILUSTRASI).', 'status' => 'Ditanggapi',
                'tanggapan' => 'Terima kasih atas masukannya, Bu (ILUSTRASI).', 'ditanggapi_oleh' => $this->ops?->id]);
        });

        $this->command?->info('Data dummy CTH-01 s.d. CTH-08 dan proposal contoh berhasil ditambahkan.');
        $this->command?->line('Akun Portal Mitra contoh: CTH-01, CTH-02 (aktif), CTH-05 (nonaktif) · kata sandi awal sama dengan SEED_PASSWORD / Ilustrasi#2026.');
    }

    private function proposal(string $nama, string $usaha, string $provinsi, string $kabupaten, string $sektor, int $nilai, int $hariLalu, string $status): Proposal
    {
        $tanggal = $this->hariIni->copy()->subDays($hariLalu)->toDateString();

        return Proposal::create([
            'nomor' => Fungsi::nomorProposal($tanggal), 'tanggal' => $tanggal, 'nama' => $nama, 'nama_usaha' => $usaha.' (Ilustrasi)',
            'no_ktp' => '3200000000'.str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT), 'no_telp' => '0800-1111-'.random_int(1000, 9999),
            'alamat' => 'Alamat ilustrasi, '.$kabupaten, 'provinsi' => $provinsi, 'kabupaten' => $kabupaten, 'sektor' => $sektor,
            'jenis' => 'Baru', 'nilai_pengajuan' => Fungsi::desimal(Fungsi::sen($nilai)), 'status' => $status,
        ]);
    }

    private function survei(Proposal $p, int $hariLalu, string $rekomendasi, ?int $nilai, string $catatan): void
    {
        $tanggal = $this->hariIni->copy()->subDays($hariLalu)->max($p->tanggal);
        Survei::create(['id_proposal' => $p->id, 'tanggal' => $tanggal->toDateString(), 'petugas' => $this->ops?->nama ?? 'Staf Operasional',
            'omzet_bulanan' => Fungsi::desimal(Fungsi::sen(random_int(5, 20) * 1_000_000)), 'rekomendasi' => $rekomendasi,
            'nilai_rekomendasi' => $nilai ? Fungsi::desimal(Fungsi::sen($nilai)) : null, 'catatan' => $catatan]);
        $p->update(['status' => 'Disurvei']); // rekomendasi petugas hanya bahan pertimbangan
    }

    /** Keputusan Manager (dicatat staf): Diterima dengan nilai disetujui, atau Ditolak. */
    private function putuskan(Proposal $p, int $hariLalu, string $keputusan, ?int $nilai, string $catatan): void
    {
        $tanggal = $this->hariIni->copy()->subDays($hariLalu)->max($p->survei()->max('tanggal'));
        $p->update(['status' => $keputusan, 'tanggal_keputusan' => $tanggal->toDateString(),
            'nilai_disetujui' => $nilai ? Fungsi::desimal(Fungsi::sen($nilai)) : null,
            'catatan_kelayakan' => $catatan, 'dinilai_oleh' => $this->ops?->id]);
    }

    private function kontrak(Proposal $p, string $no, string $nama, string $usaha, string $provinsi, string $kabupaten, string $sektor,
        int $pinjaman, int $lama, Carbon $tanggalKontrak, Carbon $mulaiCicil): Kontrak
    {
        $pinjamanSen = Fungsi::sen($pinjaman);
        $jasa = Fungsi::hitungJasa($pinjamanSen, 3, $lama);
        $kontrak = Kontrak::create([
            'no_kontrak' => $no, 'id_proposal' => $p->id, 'nama_mitra' => $nama, 'nama_usaha' => $p->nama_usaha,
            'no_ktp' => $p->no_ktp, 'no_telp' => $p->no_telp, 'alamat' => $p->alamat,
            'provinsi' => $provinsi, 'kabupaten' => $kabupaten, 'sektor' => $sektor,
            'tanggal_kontrak' => $tanggalKontrak->toDateString(), 'mulai_cicil' => $mulaiCicil->toDateString(),
            'lama_bulan' => $lama, 'pinjaman' => Fungsi::desimal($pinjamanSen), 'persen_jasa' => '3.00', 'jasa' => Fungsi::desimal($jasa),
            'angsuran_bulanan' => Fungsi::desimal(Fungsi::angsuranBulanan($pinjamanSen, $jasa, $lama)),
            'no_briva' => '88888'.str_pad(substr($no, 4), 8, '9', STR_PAD_LEFT), 'status' => 'Aktif',
            'catatan' => 'Data dummy (ILUSTRASI)',
        ]);
        $p->update(['status' => 'Dikontrakkan']);

        return $kontrak;
    }
}
