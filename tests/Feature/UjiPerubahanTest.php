<?php
namespace Tests\Feature;
use App\Models\{User, Kontrak, Konfirmasi, Jurnal, Akun};
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UjiPerubahanTest extends TestCase
{
    protected function setUp(): void { parent::setUp(); $this->withoutVite(); $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class); User::query()->update(['harus_ganti_password' => false]); }
    private function u($n) { return User::where('username', $n)->first(); }

    public function test_akun_mitra_sandi_tetap_tampil(): void
    {
        $k = Kontrak::doesntHave('pengguna')->first();
        $this->assertNotNull($k, 'perlu kontrak tanpa akun');
        $r = $this->actingAs($this->u('ops01'))->from('/akun-mitra')->post("/akun-mitra/{$k->no_kontrak}");
        $r->assertSessionHas('akun_baru');
        $mitra = User::where('username', $k->no_kontrak)->first();
        $sandi = $mitra->sandi_sementara;
        $this->assertNotEmpty($sandi);
        $this->assertStringNotContainsString($sandi, (string) \DB::table('users')->where('id', $mitra->id)->value('sandi_sementara'));
        $this->actingAs($this->u('ops01'))->get('/akun-mitra?cari='.$k->no_kontrak)->assertSee($sandi)->assertSee('Kata sandi terbaru');
        // tampil kotak info persisten
        $this->actingAs($this->u('ops01'))->withSession(['akun_baru' => ['judul' => 'Akun berhasil dibuat', 'daftar' => [[$k->no_kontrak, 'X', $sandi]]]])->get('/akun-mitra')->assertSee('Akun berhasil dibuat')->assertSee('Salin');
        // setelah mitra ganti sandi, sandi sementara dihapus
        $mitra->update(['harus_ganti_password' => true]);
        $this->actingAs($mitra->fresh())->put('/ganti-sandi', ['password_lama' => $sandi, 'password' => 'Baru12345', 'password_confirmation' => 'Baru12345'])->assertSessionHasNoErrors();
        $this->assertNull($mitra->fresh()->sandi_sementara);
    }

    public function test_cicilan_tanpa_diterima_di(): void
    {
        $k = Kontrak::where('status', 'Aktif')->get()->first(fn ($k) => \App\Support\Fungsi::posisi($k, now()->toDateString())['disalurkan']);
        $r = $this->actingAs($this->u('ops01'))->post('/cicilan', ['no_kontrak' => $k->no_kontrak, 'tanggal' => now()->toDateString(), 'no_angsuran' => 1, 'jumlah' => '100000', 'bayar' => 'Angsuran', 'pb' => 'BRI', 'no_referensi' => 'UJI-001', 'token' => (string) \Str::uuid()]);
        $r->assertSessionHasNoErrors()->assertRedirect('/cicilan/tambah?kontrak='.$k->no_kontrak);
        $j = Jurnal::where('jenis', 'Angsuran')->latest('id')->first();
        $this->assertTrue($j->detail->contains(fn ($d) => $d->kode_akun === config('tjsl.bank_utama') && (float) $d->debet > 0));
        $this->actingAs($this->u('ops01'))->get('/cicilan/tambah?kontrak='.$k->no_kontrak)->assertDontSee('Diterima di')->assertDontSee('Cara kerja');
    }

    public function test_konfirmasi_tanpa_bank_pengirim_dan_verifikasi(): void
    {
        Storage::fake('bukti');
        $mitra = User::where('peran', User::MITRA)->get()->first(fn ($m) => \App\Support\Fungsi::posisi($m->kontrak, now()->toDateString())['disalurkan']);
        $this->actingAs($mitra)->get('/mitra/konfirmasi')->assertDontSee('Bank Pengirim');
        $this->actingAs($mitra)->post('/mitra/konfirmasi', ['angsuran_ke' => 1, 'tanggal_bayar' => now()->toDateString(), 'jumlah' => '50000', 'bukti' => UploadedFile::fake()->image('b.png'), 'token' => (string) \Str::uuid()])->assertSessionHasNoErrors();
        $kf = Konfirmasi::latest('id')->first();
        $this->assertSame('BRI', $kf->bank_pengirim);
        $this->actingAs($this->u('ops01'))->get('/verifikasi?lihat='.$kf->id)->assertDontSee('Diterima di')->assertDontSee('Bank pengirim');
        $this->actingAs($this->u('ops01'))->post("/verifikasi/{$kf->id}/terima")->assertSessionHasNoErrors();
        $this->assertSame('Diterima', $kf->fresh()->status);
    }

    public function test_coa_dan_jurnal(): void
    {
        $this->actingAs($this->u('akt01'))->get('/akun')->assertDontSee('Dipakai jurnal otomatis')->assertDontSee('<th>Kas</th>', false);
        $kas = Akun::where('kas', true)->first();
        $this->actingAs($this->u('akt01'))->post('/akun', ['mode' => 'ubah', 'kode' => $kas->kode, 'nama' => $kas->nama, 'golongan' => $kas->golongan, 'posisi' => $kas->posisi, 'aktif' => 1])->assertSessionHasNoErrors();
        $this->assertTrue((bool) $kas->fresh()->kas, 'penanda kas harus tetap');
        $this->actingAs($this->u('akt01'))->get('/jurnal')->assertDontSee('Generate jurnal otomatis')->assertSee('UNIT TJSL');
        $this->actingAs($this->u('akt01'))->get('/laporan')->assertRedirect(route('laporan.posisi')); $this->actingAs($this->u('akt01'))->get('/laporan/posisi-keuangan')->assertOk()->assertDontSee('NOTA INTERN')->assertDontSee('Laporan Manajemen'); $this->actingAs($this->u('akt01'))->get('/neraca-saldo')->assertSee('UNIT TJSL')->assertSee('Jumlah Aset Lancar');
    }

    public function test_manager_hanya_laporan(): void
    {
        $m = $this->u('manager01');
        $this->actingAs($m)->get('/')->assertRedirect(route('dashboard'));
        $html = $this->actingAs($m)->get('/dashboard')->assertOk()->assertSee('Dashboard Manager')->assertSee('Efektivitas penyaluran')->getContent();
        $this->assertStringNotContainsString('Master Data', $html);
        $this->assertStringNotContainsString('Penilaian Proposal', $html);
        $this->assertStringNotContainsString('Entry Cicilan', $html);
        $this->actingAs($m)->get('/proposal')->assertForbidden();
        $this->actingAs($this->u('ops01'))->get('/dashboard')->assertOk()->assertSee('Dashboard Tim TJSL');
        $this->actingAs($m)->get('/badge')->assertOk();
    }

    public function test_survei_menentukan_status_proposal(): void
    {
        $p = \App\Models\Proposal::whereIn('status', ['Diajukan', 'Disurvei'])->first();
        $this->assertNotNull($p);
        $this->actingAs($this->u('ops01'))->post('/survei', ['id_proposal' => $p->id, 'tanggal' => now()->toDateString(), 'petugas' => 'X', 'rekomendasi' => 'Layak', 'omzet_bulanan' => '1000000', 'nilai_rekomendasi' => '5000000'])->assertSessionHasNoErrors();
        // Rekomendasi petugas bukan keputusan: status menjadi Sudah Disurvei, menunggu keputusan
        $this->assertSame('Disurvei', $p->fresh()->status);
        $this->actingAs($this->u('ops01'))->get('/survei?tab=keputusan')->assertOk()->assertSee('Tinjau & putuskan')->assertSee('Menunggu keputusan');
        $this->actingAs($this->u('ops01'))->get('/proposal')->assertSee('Menunggu Survei')->assertDontSee('Sudah Disurvei')->assertDontSee('Perlu Ditinjau');
    }

    public function test_pesan_validasi_bahasa_indonesia_di_bawah_field(): void
    {
        $ops = $this->u('ops01');
        $k = Kontrak::where('status', 'Aktif')->get()->first(fn ($k) => \App\Support\Fungsi::posisi($k, now()->toDateString())['disalurkan']);
        $r = $this->actingAs($ops)->from('/cicilan')->post('/cicilan', ['token' => (string) \Str::uuid()]);
        $r->assertSessionHasErrors(['no_kontrak' => 'Pilih Mitra Binaan terlebih dahulu.', 'jumlah' => 'Jumlah dibayar wajib diisi.']);
        $html = $this->actingAs($ops)->withSession(['errors' => (new \Illuminate\Support\ViewErrorBag)->put('default', new \Illuminate\Support\MessageBag(['jumlah' => ['Jumlah dibayar wajib diisi.']]))])->get('/cicilan/tambah?kontrak='.$k->no_kontrak)->getContent();
        $this->assertStringContainsString('<p class="pesan-galat" data-galat-server>Jumlah dibayar wajib diisi.</p>', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('window.galatServer', $html);
        $r = $this->actingAs($ops)->from('/cicilan')->post('/cicilan', ['no_kontrak' => 'X', 'tanggal' => now()->addDays(3)->toDateString(), 'jumlah' => '1', 'token' => (string) \Str::uuid()]);
        $r->assertSessionHasErrors(['no_kontrak' => 'Nomor kontrak tidak ditemukan.', 'tanggal' => 'Tanggal bayar tidak boleh melewati hari ini.']);
    }

    public function test_menu_dan_tagihan(): void
    {
        $html = $this->actingAs($this->u('ops01'))->get('/tagihan')->assertOk()->getContent();
        $this->assertStringNotContainsString('wa.me', $html);
        $this->assertStringNotContainsString('Buka WhatsApp', $html);
        $this->assertStringContainsString('/catat', $html);
        $menu = \App\Support\Fungsi::menu($this->u('ops01'));
        $this->assertSame(['Utama', 'Master Data', 'Transaksi', 'Laporan', 'Kritik & Saran'], array_keys($menu));
        $this->assertNotContains('cicilan', array_column($menu['Master Data'], 1));
        $this->assertSame('penyaluran', $menu['Transaksi'][0][1]);
        $this->assertSame('cicilan', $menu['Transaksi'][1][1]);
        $this->assertSame(['proposal', 'survei', 'kontrak', 'jaminan', 'mitra', 'akun-mitra', 'akun'], array_column($menu['Master Data'], 1));
    }

    public function test_alur_kontrak_dari_proposal_dan_penyaluran(): void
    {
        $ops = $this->u('ops01');
        $p = \App\Models\Proposal::whereIn('status', ['Diajukan', 'Disurvei'])->first();
        // survei sebelum tanggal proposal ditolak
        $this->actingAs($ops)->post('/survei', ['id_proposal' => $p->id, 'tanggal' => $p->tanggal->copy()->subDay()->toDateString(), 'petugas' => 'X', 'rekomendasi' => 'Layak', 'omzet_bulanan' => '', 'nilai_rekomendasi' => ''])
            ->assertSessionHasErrors('tanggal');
        $this->actingAs($ops)->post('/survei', ['id_proposal' => $p->id, 'tanggal' => now()->toDateString(), 'petugas' => 'X', 'rekomendasi' => 'Layak', 'omzet_bulanan' => '', 'nilai_rekomendasi' => ''])->assertSessionHasNoErrors();
        $this->assertSame('Disurvei', $p->fresh()->status);
        $this->actingAs($ops)->get('/survei?tab=keputusan&buka='.$p->id)->assertOk()->assertSee($p->nomor)->assertSee('buka: true', false);
        $this->actingAs($ops)->get('/proposal')->assertSee('Menunggu Survei')->assertDontSee('Lolos Seleksi');
        // keputusan: belum diputuskan → tidak muncul di pilihan kontrak
        $this->actingAs($ops)->get('/kontrak/tambah')->assertDontSee($p->nomor);
        $this->actingAs($ops)->post("/proposal/{$p->id}/keputusan", ['keputusan' => 'Ditolak', 'tanggal_keputusan' => now()->toDateString()])->assertSessionHasErrors('catatan_kelayakan');
        $this->actingAs($ops)->post("/proposal/{$p->id}/keputusan", ['keputusan' => 'Diterima', 'tanggal_keputusan' => now()->toDateString(), 'nilai_disetujui' => '60.000.000'])->assertSessionHasErrors('nilai_disetujui');
        $this->actingAs($ops)->post("/proposal/{$p->id}/keputusan", ['keputusan' => 'Diterima', 'tanggal_keputusan' => now()->toDateString(), 'nilai_disetujui' => '10.000.000'])
            ->assertSessionHasNoErrors()->assertSessionHas('langkah');
        $this->assertSame('Diterima', $p->fresh()->status);
        $this->actingAs($ops)->get('/proposal?tab=data&kelompok=diterima')->assertSee($p->nomor);
        $this->actingAs($ops)->get('/kontrak/tambah?proposal='.$p->id)->assertOk()->assertSee('data-isi', false)->assertSee($p->nama)->assertSee('10.000.000');
        $this->actingAs($ops)->get('/mitra-binaan/tambah')->assertRedirect(route('kontrak.tambah'));
        $data = ['id_proposal' => $p->id, 'no_kontrak' => 'UJI-77', 'nama_mitra' => $p->nama, 'provinsi' => $p->provinsi, 'kabupaten' => $p->kabupaten,
            'sektor' => $p->sektor, 'tanggal_kontrak' => now()->toDateString(), 'mulai_cicil' => now()->addMonth()->toDateString(),
            'lama_bulan' => 24, 'pinjaman' => '10.000.000', 'persen_jasa' => 3];
        $this->actingAs($ops)->post('/kontrak', array_merge($data, ['tanggal_kontrak' => now()->subYears(2)->toDateString(), 'mulai_cicil' => now()->toDateString()]))->assertSessionHasErrors('tanggal_kontrak');
        $this->actingAs($ops)->post('/kontrak', array_merge($data, ['pinjaman' => '12.000.000']))->assertSessionHasErrors('pinjaman'); // > nilai disetujui
        $this->actingAs($ops)->post('/kontrak', $data)->assertSessionHasNoErrors()->assertRedirect(route('kontrak'))->assertSessionHas('langkah');
        $this->assertSame('Dikontrakkan', $p->fresh()->status);
        $this->assertSame(1000000000, \App\Support\Fungsi::sen(\App\Models\Kontrak::find('UJI-77')->pinjaman));
        $this->actingAs($ops)->get('/kontrak?cari=UJI-77')->assertSee('Belum disalurkan');
        $this->actingAs($ops)->get('/mitra-binaan?cari=UJI-77')->assertSee('UJI-77');
        $this->actingAs($ops)->get('/mitra-binaan/UJI-77/lihat')->assertOk()->assertSee('Data Mitra Binaan')->assertSee('Cetak data mitra')->assertSee('Belum ada akun');
        $this->actingAs($ops)->get('/kontrak/UJI-77/lihat')->assertOk();
        $this->actingAs($ops)->put('/mitra-binaan/UJI-77', ['nama_mitra' => $p->nama, 'sektor' => $p->sektor, 'provinsi' => $p->provinsi, 'kabupaten' => $p->kabupaten,
            'alamat_usaha' => 'Jl. Usaha 9', 'mulai_usaha' => '2020-02-01'])->assertSessionHasNoErrors()->assertRedirect(route('mitra.lihat', 'UJI-77'));
        $this->assertSame('Jl. Usaha 9', \App\Models\Kontrak::find('UJI-77')->alamat_usaha);
        // konsisten: proposal asal ikut berubah
        $this->assertSame('Jl. Usaha 9', $p->fresh()->alamat_usaha);
        $this->assertSame('2020-02-01', $p->survei()->latest('tanggal')->first()->mulai_usaha->toDateString());
        // ubah proposal yang sudah berkontrak -> Mitra Binaan ikut berubah
        $pp = $p->fresh();
        $this->actingAs($ops)->post("/proposal/{$pp->id}/ubah", ['tanggal' => $pp->tanggal->toDateString(), 'nama' => 'Nama Baru Uji', 'jenis' => $pp->jenis,
            'provinsi' => $pp->provinsi, 'kabupaten' => $pp->kabupaten, 'sektor' => $pp->sektor, 'nilai_pengajuan' => \App\Support\Fungsi::angka($pp->nilai_pengajuan),
            'alamat_usaha' => 'Jl. Usaha 10'])->assertSessionHasNoErrors();
        $this->assertSame('Nama Baru Uji', \App\Models\Kontrak::find('UJI-77')->nama_mitra);
        $this->assertSame('Jl. Usaha 10', \App\Models\Kontrak::find('UJI-77')->alamat_usaha);
        $this->actingAs($ops)->get('/akun-mitra')->assertOk()->assertSee('Status akun')->assertDontSee('<th>Wilayah</th>', false);
        foreach (['pilihan', 'lokasi', 'kolektibilitas', 'sektor', 'semua'] as $c) {
            $this->actingAs($ops)->get('/kolektibilitas?cetak='.$c)->assertOk()->assertSee('Kolektibilitas');
        }
        $this->actingAs($ops)->get('/kolektibilitas?cetak=ngawur')->assertNotFound();
        $this->actingAs($ops)->get('/proposal/'.$p->id.'/lihat')->assertOk()->assertSee($p->nomor)->assertSee('Hasil survei')->assertSee('UJI-77');
        $this->actingAs($ops)->get('/survei?tab=riwayat')->assertOk()->assertSee(route('proposal.lihat', $p), false);
        $jm = \App\Models\Jaminan::query()->first();
        if ($jm) { $this->actingAs($ops)->get('/jaminan/'.$jm->id.'/lihat')->assertOk()->assertSee('Data jaminan'); }
        $sal = \App\Models\Penyaluran::query()->first();
        if ($sal) { $this->actingAs($ops)->get('/penyaluran/'.$sal->id.'/lihat')->assertOk()->assertSee('Data penyaluran')->assertSee('Jurnal penyaluran'); }
        $this->actingAs($ops)->get('/kolektibilitas/UJI-77')->assertOk()->assertSee('Jadwal angsuran')->assertSee('Riwayat pembayaran cicilan');
        $this->actingAs($ops)->get('/akun-mitra?status=sudah')->assertOk()->assertSee('Sudah ada akun')->assertSee('Belum ada akun');
        $this->actingAs($ops)->get('/proposal?tab=data&kelompok=diterima')->assertSee($p->nomor)->assertDontSee('Diputuskan');
        // ubah proposal (tanpa hapus)
        $this->actingAs($ops)->get("/proposal/{$p->id}/ubah")->assertOk()->assertSee('Ubah proposal');
        $this->actingAs($ops)->post("/proposal/{$p->id}/ubah", ['tanggal' => $p->tanggal->toDateString(), 'nama' => $p->nama.' X', 'jenis' => 'Baru', 'provinsi' => $p->provinsi,
            'kabupaten' => $p->kabupaten, 'sektor' => $p->sektor, 'nilai_pengajuan' => '9.000.000', 'alamat_usaha' => 'Pasar Baru'])->assertSessionHasNoErrors();
        $this->assertSame('Pasar Baru', $p->fresh()->alamat_usaha);
        $this->actingAs($ops)->post('/proposal', ['tanggal' => now()->toDateString(), 'nama' => 'Uji Batas', 'jenis' => 'Baru', 'provinsi' => $p->provinsi,
            'kabupaten' => $p->kabupaten, 'sektor' => $p->sektor, 'nilai_pengajuan' => '50.000.001'])->assertSessionHasErrors('nilai_pengajuan');

        \Illuminate\Support\Facades\Storage::fake('bukti');
        $gambar = \Illuminate\Http\UploadedFile::fake()->image('bukti.png')->size(300);
        $this->actingAs($ops)->post('/penyaluran', ['no_kontrak' => 'UJI-77', 'tanggal' => now()->subYear()->toDateString()])->assertSessionHasErrors('tanggal');
        $this->actingAs($ops)->post('/penyaluran', ['no_kontrak' => 'UJI-77', 'tanggal' => now()->toDateString(), 'rekening_sumber' => '1-101', 'bank_tujuan' => 'BCA', 'bukti' => $gambar])->assertSessionHasNoErrors();
        $py = \App\Models\Penyaluran::where('no_kontrak', 'UJI-77')->first();
        $this->assertSame('1-103', $py->rekening_sumber);
        $this->assertSame('BRI', $py->bank_tujuan);
        \Illuminate\Support\Facades\Storage::disk('bukti')->assertExists($py->file_bukti);
        $this->actingAs($ops)->get(route('penyaluran.bukti', $py))->assertOk();
        $this->actingAs($ops)->get('/kontrak?cari=UJI-77')->assertSee('Disalurkan '.\App\Support\Fungsi::tanggal(now()));
        $pdf = \Illuminate\Http\UploadedFile::fake()->create('x.pdf', 100, 'application/pdf');
        $k2 = \App\Models\Kontrak::where('status', 'Aktif')->doesntHave('penyaluran')->first();
        if ($k2) {
            $this->actingAs($ops)->post('/penyaluran', ['no_kontrak' => $k2->no_kontrak, 'tanggal' => now()->toDateString(), 'bukti' => $pdf])->assertSessionHasErrors('bukti');
        }
    }

    public function test_login_portal_mitra(): void
    {
        $this->app['auth']->forgetGuards();
        $mitra = User::where('peran', User::MITRA)->first();
        $mitra->update(['password' => \Hash::make('Rahasia123'), 'harus_ganti_password' => false, 'aktif' => true]);

        $this->get('/mitra/login')->assertOk()->assertSee('Masuk ke Akun Mitra')->assertSee('Kelola pinjaman usaha Anda dengan mudah')->assertSee('Contoh: PK5089');
        $this->get('/mitra/lupa-sandi')->assertOk()->assertSee('Lupa kata sandi?')->assertSee('Kembali ke halaman masuk');
        // tamu yang membuka portal diarahkan ke login mitra
        $this->get('/mitra/beranda')->assertRedirect('/mitra/login');
        $this->get('/mitra')->assertRedirect();

        // field kosong
        $this->from('/mitra/login')->post('/mitra/login', [])->assertRedirect('/mitra/login')
            ->assertSessionHasErrors(['no_kontrak' => 'Nomor kontrak wajib diisi.', 'password' => 'Kata sandi wajib diisi.']);
        // sandi salah: nomor kontrak tetap terisi
        $this->from('/mitra/login')->post('/mitra/login', ['no_kontrak' => $mitra->username, 'password' => 'salah123'])
            ->assertSessionHasErrors(['password' => 'Nomor kontrak atau kata sandi salah.'])->assertSessionHasInput('no_kontrak', $mitra->username);
        $html = $this->withSession(['_old_input' => ['no_kontrak' => $mitra->username], 'errors' => (new \Illuminate\Support\ViewErrorBag)->put('default', new \Illuminate\Support\MessageBag(['password' => ['Nomor kontrak atau kata sandi salah.']]))])->get('/mitra/login')->getContent();
        $this->assertStringContainsString('value="'.$mitra->username.'"', $html);
        $this->assertStringContainsString('<p class="pesan-galat" data-galat-server>Nomor kontrak atau kata sandi salah.</p>', $html);

        // akun pegawai ditolak
        User::where('username', 'ops01')->update(['password' => \Hash::make('Rahasia123')]);
        $this->from('/mitra/login')->post('/mitra/login', ['no_kontrak' => 'ops01', 'password' => 'Rahasia123'])
            ->assertSessionHasErrors(['no_kontrak' => 'Akun ini tidak terdaftar sebagai Mitra Binaan.']);
        $this->assertGuest();

        // berhasil -> /mitra/beranda
        $this->post('/mitra/login', ['no_kontrak' => $mitra->username, 'password' => 'Rahasia123'])->assertRedirect('/mitra/beranda');
        $this->assertAuthenticatedAs($mitra);
        $this->get('/mitra/beranda')->assertOk();
        // keluar kembali ke login mitra
        $this->post('/keluar')->assertRedirect('/mitra/login');
        // login pegawai tetap jalan
        $this->post('/masuk', ['username' => 'ops01', 'password' => 'Rahasia123'])->assertRedirect('/');
        $this->post('/keluar')->assertRedirect('/masuk');
    }
}
