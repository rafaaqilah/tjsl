<?php

namespace Tests\Feature;

use App\Models\Jaminan;
use App\Models\Jurnal;
use App\Models\Konfirmasi;
use App\Models\Kontrak;
use App\Models\Proposal;
use App\Models\User;
use App\Support\Fungsi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Pengujian alur utama SI TJSL memakai data contoh ILUSTRASI dari DatabaseSeeder.
 */
class AlurTjslTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(config('tjsl.bukti.disk'));
        $this->seed();
        User::query()->update(['harus_ganti_password' => false]);
    }

    private function pengguna(string $username): User
    {
        return User::query()->where('username', $username)->firstOrFail();
    }

    private function jumlahJurnalAngsuran(string $noKontrak): int
    {
        return Jurnal::query()->where('no_kontrak', $noKontrak)->where('jenis', 'Angsuran')->count();
    }

    public function test_login_dengan_username_dan_wajib_ganti_sandi_sementara(): void
    {
        $this->pengguna('ops01')->update(['harus_ganti_password' => true]);

        $this->post('/masuk', ['username' => 'ops01', 'password' => 'Ilustrasi#2026'])->assertRedirect('/');
        $this->get('/dashboard')->assertRedirect('/ganti-sandi');
        $this->put('/ganti-sandi', ['password_lama' => 'Ilustrasi#2026', 'password' => 'SandiBaru2026', 'password_confirmation' => 'SandiBaru2026'])
            ->assertSessionHasNoErrors();
        $this->get('/dashboard')->assertOk()->assertSee('Dashboard Tim TJSL');
    }

    public function test_login_dikunci_setelah_lima_kali_salah(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk', ['username' => 'ops01', 'password' => 'salah']);
        }
        $this->post('/masuk', ['username' => 'ops01', 'password' => 'Ilustrasi#2026'])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_akses_menu_sesuai_peran(): void
    {
        $this->actingAs($this->pengguna('ops01'));
        foreach (['/dashboard', '/mitra-binaan', '/proposal', '/survei', '/kontrak', '/jaminan', '/cicilan', '/verifikasi', '/kolektibilitas', '/kritik-saran', '/kartu-piutang'] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (['/jurnal', '/penyaluran', '/buku-besar', '/neraca-saldo', '/akun', '/akun-mitra', '/tagihan', '/laporan', '/laporan/calk'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/pengguna')->assertForbidden();
        $this->get('/jurnal')->assertSee('Input jurnal')->assertSee('Generate jurnal otomatis');
        $this->actingAs($this->pengguna('manager01'))->post('/jurnal', [])->assertForbidden();
        $this->actingAs($this->pengguna('ops01'));

        $this->actingAs($this->pengguna('akt01'));
        foreach (['/jurnal', '/penyaluran', '/buku-besar', '/neraca-saldo', '/akun', '/cicilan', '/kartu-piutang?kontrak=6004'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/verifikasi')->assertOk();
        $this->post('/verifikasi/'.Konfirmasi::query()->value('id').'/terima', ['rekening' => '1-103'])->assertForbidden();

        $this->actingAs($this->pengguna('6002'));
        foreach (['/mitra', '/mitra/konfirmasi', '/mitra/kartu-piutang', '/mitra/kritik-saran'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/dashboard')->assertForbidden();
    }

    public function test_menu_dikelompokkan_master_data_transaksi_kritik_laporan(): void
    {
        $this->actingAs($this->pengguna('ops01'))->get('/dashboard')
            ->assertSeeInOrder(['Master Data', 'Mitra Binaan', 'Proposal', 'Survei', 'Kontrak', 'Jaminan', 'Penyaluran Dana', 'Entry Cicilan', 'Akun Mitra Binaan',
                'Transaksi', 'Jurnal Umum', 'Verifikasi Konfirmasi', 'Kolektibilitas', 'Tunggakan &amp; Surat Tagih',
                'Kritik &amp; Saran', 'Laporan', 'Kartu Piutang', 'Laporan Bulanan / Triwulan', 'Posisi Keuangan', 'Aktivitas', 'Arus Kas',
                'Kinerja', 'CALK', 'Laporan Kolektibilitas', 'Buku Besar', 'Neraca Saldo'], false);
    }

    public function test_entry_mitra_penyaluran_dan_cicilan_langsung_masuk_kartu_piutang(): void
    {
        $this->actingAs($this->pengguna('ops01'))->post('/mitra-binaan', [
            'no_kontrak' => 'PK-7001', 'nama_mitra' => 'Mitra Uji', 'provinsi' => 'Jawa Tengah', 'kabupaten' => 'Kab. Tegal',
            'sektor' => 'Jasa', 'tanggal_kontrak' => now()->subMonths(2)->toDateString(), 'mulai_cicil' => now()->toDateString(),
            'lama_bulan' => 12, 'pinjaman' => '12.000.000', 'persen_jasa' => '6',
        ])->assertSessionHasNoErrors();

        $kontrak = Kontrak::findOrFail('PK-7001');
        $this->assertSame('720000.00', $kontrak->jasa);
        $this->assertSame('1060000.00', $kontrak->angsuran_bulanan);

        $this->actingAs($this->pengguna('ops01'))->post('/penyaluran', ['no_kontrak' => 'PK-7001', 'tanggal' => now()->subMonths(2)->toDateString(),
            'rekening_sumber' => '1-103', 'bank_tujuan' => 'BRI', 'no_rekening_tujuan' => '0123', 'atas_nama' => 'Mitra Uji'])
            ->assertSessionHasNoErrors();
        $this->post('/penyaluran', ['no_kontrak' => 'PK-7001', 'tanggal' => now()->toDateString(), 'rekening_sumber' => '1-103', 'bank_tujuan' => 'BRI'])
            ->assertSessionHasErrors('no_kontrak');
        $this->assertNotNull(\App\Models\Penyaluran::query()->where('no_kontrak', 'PK-7001')->value('id_jurnal'), 'Penyaluran otomatis dijurnal');
        $this->assertSame(1, Jurnal::query()->where('no_kontrak', 'PK-7001')->where('jenis', 'Penyaluran')->count(), 'Penyaluran tidak boleh dobel');

        $token = (string) Str::uuid();
        $data = ['no_kontrak' => 'PK-7001', 'tanggal' => now()->toDateString(), 'jumlah' => '1.060.000', 'rekening' => '1-103', 'token' => $token];
        $this->actingAs($this->pengguna('ops01'))->post('/cicilan', $data)->assertSessionHasNoErrors();
        $this->post('/cicilan', $data);
        $this->assertSame(1, $this->jumlahJurnalAngsuran('PK-7001'), 'Tombol simpan ditekan dua kali tetap satu jurnal');

        $posisi = Fungsi::posisi($kontrak, now()->toDateString());
        $this->assertSame(Fungsi::sen('1000000'), $posisi['angsuran_pokok']);
        $this->assertSame(Fungsi::sen('60000'), $posisi['angsuran_jasa']);
        $this->assertSame(Fungsi::sen('11000000'), $posisi['saldo_pokok']);

        $this->get('/kartu-piutang?kontrak=PK-7001')->assertOk()->assertSee('11.000.000');
        $this->get('/dashboard')->assertSee('1.060.000');
    }

    public function test_referensi_mutasi_bank_tidak_bisa_dipakai_dua_kali(): void
    {
        $this->actingAs($this->pengguna('ops01'));
        $data = ['no_kontrak' => '6003', 'tanggal' => now()->toDateString(), 'jumlah' => '500000', 'rekening' => '1-103', 'referensi' => 'BRIVA-123'];
        $this->post('/cicilan', $data + ['token' => (string) Str::uuid()])->assertSessionHasNoErrors();
        $this->post('/cicilan', $data + ['token' => (string) Str::uuid()])->assertSessionHasErrors('referensi');
    }

    public function test_pembagian_cicilan_jasa_lalu_pokok_tertunggak_lalu_kelebihan(): void
    {
        $kontrak = Kontrak::findOrFail('6002');
        $posisi = Fungsi::posisi($kontrak, now()->toDateString());
        $this->assertGreaterThan(0, $posisi['tunggakan']);

        $bagian = Fungsi::bagiCicilan($kontrak, $posisi['saldo_jumlah'] + Fungsi::sen(100000), now()->toDateString());
        $this->assertSame($posisi['saldo_pokok'], $bagian['pokok']);
        $this->assertSame($posisi['saldo_jasa'], $bagian['jasa']);
        $this->assertSame(Fungsi::sen(100000), $bagian['lebih']);

        $kecil = Fungsi::bagiCicilan($kontrak, Fungsi::sen(100000), now()->toDateString());
        $this->assertSame(Fungsi::sen(100000), $kecil['jasa'], 'Uang kecil dipakai untuk jasa tertunggak dulu');
        $this->assertSame(0, $kecil['pokok']);
    }

    public function test_jurnal_manual_dengan_nomor_kontrak_masuk_kartu_piutang(): void
    {
        $kontrak = Kontrak::findOrFail('6003');
        $sebelum = Fungsi::posisi($kontrak, now()->toDateString())['saldo_pokok'];

        $this->actingAs($this->pengguna('akt01'))->post('/jurnal', [
            'tanggal' => now()->toDateString(), 'jenis' => 'Angsuran', 'no_kontrak' => '6003', 'keterangan' => 'Setoran tunai', 'token' => (string) Str::uuid(),
            'baris' => [
                ['kode_akun' => '1-101', 'debet' => '250.000', 'kredit' => ''],
                ['kode_akun' => '1-201', 'debet' => '', 'kredit' => '250.000'],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame($sebelum - Fungsi::sen(250000), Fungsi::posisi($kontrak, now()->toDateString())['saldo_pokok']);
    }

    public function test_jurnal_tidak_seimbang_ditolak_dan_angsuran_wajib_kontrak(): void
    {
        $this->actingAs($this->pengguna('ops01'));
        $jumlah = Jurnal::count();
        $this->post('/jurnal', ['tanggal' => now()->toDateString(), 'jenis' => 'Beban', 'keterangan' => 'x', 'token' => (string) Str::uuid(),
            'baris' => [['kode_akun' => '5-103', 'debet' => '10000'], ['kode_akun' => '1-103', 'kredit' => '9000']]])->assertSessionHasErrors('baris');
        $this->post('/jurnal', ['tanggal' => now()->toDateString(), 'jenis' => 'Angsuran', 'keterangan' => 'x', 'token' => (string) Str::uuid(),
            'baris' => [['kode_akun' => '1-103', 'debet' => '10000'], ['kode_akun' => '1-201', 'kredit' => '10000']]])->assertSessionHasErrors('no_kontrak');
        $this->assertSame($jumlah, Jurnal::count());
    }

    public function test_konfirmasi_mitra_diterima_sekali_menjadi_jurnal(): void
    {
        $this->actingAs($this->pengguna('6001'))->post('/mitra/konfirmasi', [
            'angsuran_ke' => 13, 'bank_pengirim' => 'BRI', 'catatan' => 'uji',
            'tanggal_bayar' => now()->toDateString(), 'jumlah' => '2.250.000', 'token' => (string) Str::uuid(),
            'bukti' => UploadedFile::fake()->image('bukti.jpg')->size(300),
        ])->assertSessionHasNoErrors();
        $konfirmasi = Konfirmasi::query()->latest('id')->firstOrFail();
        $this->actingAs($this->pengguna('akt01'))->get('/verifikasi')->assertSee('Ani Lestari');
        $this->actingAs($this->pengguna('6001'));
        Storage::disk(config('tjsl.bukti.disk'))->assertExists($konfirmasi->file_bukti);

        $sebelum = $this->jumlahJurnalAngsuran('6001');
        $this->actingAs($this->pengguna('ops01'))->post("/verifikasi/{$konfirmasi->id}/terima", ['rekening' => '1-103'])->assertSessionHasNoErrors();
        $this->post("/verifikasi/{$konfirmasi->id}/terima", ['rekening' => '1-103']);
        $this->assertSame($sebelum + 1, $this->jumlahJurnalAngsuran('6001'));
        $this->assertSame('Diterima', $konfirmasi->fresh()->status);

        $this->post("/verifikasi/{$konfirmasi->id}/tolak", ['alasan_tolak' => 'Coba tolak'])->assertSessionHas('galat');
    }

    public function test_bukti_hanya_jpg_png_pdf_maks_2mb_dan_tidak_publik(): void
    {
        $this->actingAs($this->pengguna('6001'));
        $this->post('/mitra/konfirmasi', ['angsuran_ke' => 13, 'bank_pengirim' => 'BRI', 'tanggal_bayar' => now()->toDateString(), 'jumlah' => '1000', 'token' => (string) Str::uuid(),
            'bukti' => UploadedFile::fake()->create('bukti.docx', 10)])->assertSessionHasErrors('bukti');
        $this->post('/mitra/konfirmasi', ['angsuran_ke' => 13, 'bank_pengirim' => 'BRI', 'tanggal_bayar' => now()->toDateString(), 'jumlah' => '1000', 'token' => (string) Str::uuid(),
            'bukti' => UploadedFile::fake()->image('besar.png')->size(2100)])->assertSessionHasErrors('bukti');

        $lain = Konfirmasi::query()->firstOrFail();
        $this->get("/mitra/bukti/{$lain->id}")->assertForbidden();
        $this->assertStringNotContainsString('public', config('filesystems.disks.bukti.root'));
    }

    public function test_kolektibilitas_dari_hari_telat_sesuai_laporan_manajemen(): void
    {
        $this->assertSame('Lancar', Fungsi::kolektibilitas(30));
        $this->assertSame('Kurang Lancar', Fungsi::kolektibilitas(31));
        $this->assertSame('Kurang Lancar', Fungsi::kolektibilitas(180));
        $this->assertSame('Diragukan', Fungsi::kolektibilitas(270));
        $this->assertSame('Macet', Fungsi::kolektibilitas(271));

        $hasil = Fungsi::daftarPosisi(now()->toDateString())->mapWithKeys(fn ($b) => [$b['kontrak']->no_kontrak => $b['posisi']['kolektibilitas']]);
        $this->assertSame('Lancar', $hasil['6001']);
        $this->assertSame('Kurang Lancar', $hasil['6002']);
        $this->assertSame('Diragukan', $hasil['6004']);
        $this->assertSame('Macet', $hasil['6005']);
        $this->assertSame('Lunas', $hasil['6009']);
        $this->assertSame('Belum Disalurkan', $hasil['6011']);

        $this->actingAs($this->pengguna('manager01'))->get('/kolektibilitas?provinsi=Jawa%20Barat')->assertOk()
            ->assertSee('Dedi Kurnia')->assertDontSee('Budi Santoso');
    }

    public function test_neraca_saldo_seimbang_dan_piutang_sama_dengan_kartu(): void
    {
        $neraca = Fungsi::neracaSaldo(now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString());
        $this->assertTrue($neraca['seimbang']);

        $piutangBuku = collect($neraca['baris'])->first(fn ($b) => $b['akun']->kode === '1-201')['akhir_debet'];
        $totalKartu = Fungsi::daftarPosisi(now()->endOfMonth()->toDateString())->sum('posisi.saldo_pokok');
        $this->assertSame($piutangBuku, $totalKartu);
    }

    public function test_proposal_survei_penilaian_lalu_menjadi_mitra(): void
    {
        $this->actingAs($this->pengguna('ops01'))->post('/proposal', [
            'tanggal' => now()->toDateString(), 'nama' => 'Calon Uji', 'provinsi' => 'Banten', 'kabupaten' => 'Kab. Lebak',
            'sektor' => 'Perdagangan', 'jenis' => 'Baru', 'nilai_pengajuan' => '15.000.000',
        ])->assertSessionHasNoErrors();
        $proposal = Proposal::query()->where('nama', 'Calon Uji')->firstOrFail();

        $this->post('/proposal', ['tanggal' => now()->toDateString(), 'nama' => 'Salah Wilayah', 'provinsi' => 'Banten', 'kabupaten' => 'Kab. Garut',
            'sektor' => 'Jasa', 'jenis' => 'Baru', 'nilai_pengajuan' => '1000'])->assertSessionHasErrors('kabupaten');

        $this->post('/survei', ['id_proposal' => $proposal->id, 'tanggal' => now()->toDateString(), 'petugas' => 'Petugas', 'rekomendasi' => 'Layak'])
            ->assertSessionHasNoErrors();
        $this->put("/proposal/{$proposal->id}/nilai", ['hasil' => 'Layak'])->assertForbidden();

        $this->actingAs($this->pengguna('manager01'))->put("/proposal/{$proposal->id}/nilai", ['hasil' => 'Layak'])->assertSessionHasNoErrors();
        $this->assertSame('Layak', $proposal->fresh()->status);

        $this->actingAs($this->pengguna('ops01'))->get("/mitra-binaan/tambah?proposal={$proposal->id}")->assertOk()->assertSee('Calon Uji');
    }

    public function test_jaminan_hanya_kembali_bila_lunas(): void
    {
        $this->actingAs($this->pengguna('ops01'));
        $belumLunas = Jaminan::query()->where('no_kontrak', '6001')->firstOrFail();
        $this->put("/jaminan/{$belumLunas->id}/kembali", ['tanggal_kembali' => now()->toDateString()])->assertSessionHas('galat');
        $this->assertNull($belumLunas->fresh()->tanggal_kembali);

        $lunas = Jaminan::query()->where('no_kontrak', '6009')->firstOrFail();
        $this->put("/jaminan/{$lunas->id}/kembali", ['tanggal_kembali' => now()->toDateString()])->assertSessionHas('sukses');
    }

    public function test_kritik_saran_mitra_masuk_ke_panel_tim_tjsl(): void
    {
        $this->actingAs($this->pengguna('6002'))->post('/mitra/kritik-saran', ['isi' => 'Mohon jadwal pelatihan pemasaran.'])->assertSessionHasNoErrors();
        foreach (['ops01', 'akt01', 'manager01', 'admin01'] as $u) {
            $this->actingAs($this->pengguna($u))->get('/kritik-saran')->assertOk()->assertSee('Mohon jadwal pelatihan pemasaran.');
        }
        $this->actingAs($this->pengguna('ops01'))->getJson('/badge')->assertJsonPath('kritik-saran', 2);
    }

    public function test_surat_tagih_terbit_bernomor_dan_bisa_dicetak(): void
    {
        $this->actingAs($this->pengguna('ops01'));
        $this->post('/tagihan/surat', ['no_kontrak' => '6004', 'tanggal' => now()->toDateString()])->assertSessionHas('sukses');
        $surat = \App\Models\Penagihan::query()->where('no_kontrak', '6004')->where('cara', 'Surat')->latest('id')->firstOrFail();
        $this->assertStringStartsWith('ST-'.now()->format('Y/m').'/', $surat->nomor_surat);
        $this->get('/tagihan?tab=surat')->assertSee($surat->nomor_surat);
        $this->get("/tagihan/{$surat->id}/cetak")->assertOk()->assertSee('Surat Tagihan Angsuran')->assertSee('Dedi Kurnia');

        $this->post('/tagihan/surat', ['no_kontrak' => '6003', 'tanggal' => now()->toDateString()])->assertSessionHas('galat');

        $this->post('/tagihan/catat', ['no_kontrak' => '6004', 'cara' => 'WhatsApp', 'tanggal' => now()->toDateString(), 'hasil' => 'Dibalas'])->assertSessionHas('sukses');
        $this->get('/tagihan')->assertSee('Dibalas');
    }

    public function test_akun_mitra_dibuat_dari_master_data_dan_wajib_ganti_sandi(): void
    {
        $this->actingAs($this->pengguna('ops01'))->post('/akun-mitra/6003')->assertSessionHas('sukses');
        preg_match('/sementara: (\S+)/', session('sukses'), $cocok);
        $this->post('/keluar');
        $this->post('/masuk', ['username' => '6003', 'password' => $cocok[1]])->assertRedirect('/');
        $this->get('/mitra')->assertRedirect('/ganti-sandi');
    }

    public function test_laporan_posisi_seimbang_dan_arus_kas_cocok(): void
    {
        $akhir = now()->endOfMonth()->toDateString();
        $this->assertTrue(Fungsi::laporanPosisi($akhir)['seimbang']);
        $this->assertTrue(Fungsi::laporanArusKas(now()->startOfMonth()->toDateString(), $akhir)['cocok']);
        $aktivitas = Fungsi::laporanAktivitas(now()->startOfMonth()->toDateString(), $akhir);
        $this->assertSame($aktivitas['aset_neto_akhir'][1], Fungsi::laporanPosisi($akhir)['aset_neto']['jumlah'][0]);

        $kinerja = Fungsi::laporanKinerja($akhir);
        $this->assertSame($kinerja['total_saldo'], Fungsi::daftarPosisi($akhir)->filter(fn ($b) => $b['posisi']['disalurkan'] && ! $b['posisi']['lunas'])->sum('posisi.saldo_pokok'));
        $this->assertSame(2, Fungsi::skor(61.72, 'skor_kolektibilitas'));
        $this->assertSame(0, Fungsi::skor(28.09, 'skor_efektivitas'));

        $this->actingAs($this->pengguna('manager01'))->get('/laporan?periode=triwulan&nomor=4')->assertOk()
            ->assertSee('RINGKASAN EKSEKUTIF')->assertSee('Laporan Posisi Keuangan')->assertSee('Tingkat Pengembalian Pinjaman Mitra Binaan');
    }

    public function test_generate_jurnal_untuk_penyaluran_yang_belum_berjurnal(): void
    {
        $kontrak = Kontrak::findOrFail('6011');
        \App\Models\Penyaluran::create(['no_kontrak' => '6011', 'tanggal' => now()->toDateString(), 'jumlah' => $kontrak->pinjaman, 'rekening_sumber' => '1-103', 'bank_tujuan' => 'BRI']);
        $this->assertFalse(Fungsi::posisi($kontrak, now()->toDateString())['disalurkan']);

        $this->actingAs($this->pengguna('manager01'))->post('/jurnal/generate')->assertForbidden();
        $this->actingAs($this->pengguna('ops01'))->post('/jurnal/generate')->assertSessionHas('sukses');
        $this->post('/jurnal/generate')->assertSessionHas('peringatan');

        $this->assertTrue(Fungsi::posisi($kontrak, now()->toDateString())['disalurkan']);
        $this->assertSame(1, Jurnal::query()->where('no_kontrak', '6011')->where('jenis', 'Penyaluran')->count());
    }

    public function test_daftar_akun_bisa_ditambah_dan_kode_ganda_ditolak(): void
    {
        $this->actingAs($this->pengguna('ops01'))->get('/akun')->assertOk()->assertSee('Input akun')->assertDontSee('Input akun baru');
        $this->get('/akun/tambah')->assertOk()->assertSee('Input akun baru')->assertSee('Kembali ke daftar akun');
        $this->post('/akun', ['mode' => 'tambah', 'kode' => '1-104', 'nama' => 'Bank BNI', 'golongan' => 'Aset Lancar', 'posisi' => 'D', 'kas' => '1', 'aktif' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(\App\Models\Akun::find('1-104')->kas);
        $this->post('/akun', ['mode' => 'tambah', 'kode' => '1-104', 'nama' => 'Lain', 'golongan' => 'Aset Lancar', 'posisi' => 'D', 'aktif' => '1'])
            ->assertSessionHasErrors('kode');
        $this->post('/akun', ['mode' => 'ubah', 'kode' => '1-104', 'nama' => 'Bank BNI Program', 'golongan' => 'Aset Lancar', 'posisi' => 'D', 'kas' => '1', 'aktif' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Bank BNI Program', \App\Models\Akun::find('1-104')->nama);
        $this->actingAs($this->pengguna('manager01'))->post('/akun', ['mode' => 'tambah', 'kode' => '9-9'])->assertForbidden();
    }

    public function test_tombol_input_membuka_halaman_form_di_menu_yang_sama(): void
    {
        $this->actingAs($this->pengguna('ops01'));
        $halaman = [
            '/mitra-binaan' => ['/mitra-binaan/tambah', 'Simpan Mitra Binaan'],
            '/proposal' => ['/proposal/tambah', 'Simpan proposal'],
            '/survei' => ['/survei/tambah', 'Simpan hasil survei'],
            '/jaminan' => ['/jaminan/tambah', 'Simpan jaminan'],
            '/penyaluran' => ['/penyaluran/tambah', 'Simpan penyaluran'],
            '/cicilan' => ['/cicilan/tambah', 'Simpan cicilan'],
            '/jurnal' => ['/jurnal/tambah', 'Simpan jurnal'],
            '/akun' => ['/akun/tambah', 'Simpan akun'],
        ];
        foreach ($halaman as $daftar => [$form, $tombol]) {
            $this->get($daftar)->assertOk()->assertSee($form, false)->assertDontSee($tombol);
            $this->get($form)->assertOk()->assertSee($tombol)->assertSee('Kembali ke');
        }
        $this->get('/mitra-binaan/6001/ubah')->assertOk()->assertSee('Ubah data mitra 6001');
        $this->get('/kontrak/6001/ubah')->assertOk()->assertSee('Ubah kontrak 6001');
        $this->get('/akun/1-101/ubah')->assertOk()->assertSee('Ubah akun 1-101');
        $this->get('/tagihan/6004/catat')->assertOk()->assertSee('Catat penagihan');
        $kritik = \App\Models\KritikSaran::query()->firstOrFail();
        $this->get("/kritik-saran/{$kritik->id}/tanggapi")->assertOk()->assertSee('Kirim tanggapan');

        // Isian salah kembali ke halaman form, bukan ke daftar
        $this->from('/jaminan/tambah')->post('/jaminan', [])->assertRedirect('/jaminan/tambah');

        $this->actingAs($this->pengguna('admin01'))->get('/pengguna/tambah')->assertOk()->assertSee('Tambah pengguna Tim TJSL');
        $this->actingAs($this->pengguna('manager01'))->get('/jurnal/tambah')->assertForbidden();
    }

    public function test_penyisihan_dari_kertas_kerja_dijurnal_dan_masuk_calk(): void
    {
        $this->actingAs($this->pengguna('akt01'));
        $this->get('/penyisihan/kertas-kerja')->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $saldoAwal = Fungsi::saldoSemuaAkun(now()->toDateString())['1-202'];
        $this->assertSame(Fungsi::sen(3_500_000), $saldoAwal);

        $this->post('/penyisihan', ['tanggal' => now()->toDateString(), 'nilai' => ['Industri' => '2.000.000', 'Jasa' => '3.000.000', 'Pertanian' => '']])
            ->assertSessionHas('sukses');
        $this->assertSame(Fungsi::sen(5_000_000), Fungsi::saldoSemuaAkun(now()->toDateString())['1-202']);
        $jurnal = Jurnal::query()->where('jenis', 'Penyisihan')->latest('id')->with('detail')->firstOrFail();
        $this->assertSame('1500000.00', $jurnal->detail->firstWhere('kode_akun', '5-106')->debet);

        $calk = Fungsi::laporanCalk(now()->toDateString());
        $pos = collect($calk['pos'])->firstWhere('judul', 'Alokasi Penyisihan Piutang Pinjaman Mitra Binaan');
        $this->assertSame([['Sektor Industri', [-Fungsi::sen(2_000_000), 0]], ['Sektor Jasa', [-Fungsi::sen(3_000_000), 0]]], $pos['rincian']);
        $this->assertTrue(Fungsi::laporanPosisi(now()->toDateString())['seimbang']);

        // Penyisihan diturunkan: jurnal balik
        $this->post('/penyisihan', ['tanggal' => now()->toDateString(), 'nilai' => ['Industri' => '1.000.000']])->assertSessionHas('sukses');
        $this->assertSame(Fungsi::sen(1_000_000), Fungsi::saldoSemuaAkun(now()->toDateString())['1-202']);
    }

    public function test_unduh_excel_tersedia_di_laporan_dan_daftar(): void
    {
        $this->actingAs($this->pengguna('ops01'));
        foreach (['/laporan', '/laporan/posisi-keuangan', '/laporan/arus-kas', '/laporan/kinerja', '/laporan/calk', '/laporan/kolektibilitas',
            '/kartu-piutang', '/kartu-piutang?kontrak=6004', '/kolektibilitas', '/jurnal', '/buku-besar', '/neraca-saldo', '/cicilan', '/penyaluran'] as $url) {
            $this->get($url)->assertOk()->assertSee('Unduh Excel');
            $pemisah = str_contains($url, '?') ? '&' : '?';
            $this->get($url.$pemisah.'unduh=excel')->assertOk()
                ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        }
    }
}
