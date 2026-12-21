<?php

namespace Tests\Feature;

use App\Models\JejakAudit;
use App\Models\Jurnal;
use App\Models\Konfirmasi;
use App\Models\Kontrak;
use App\Models\User;
use App\Support\Fungsi;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class EntryCicilanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        User::query()->update(['harus_ganti_password' => false]);
        User::where('username', 'ops01')->update(['password' => Hash::make('Rahasia123')]);
    }

    private function ops(): User
    {
        return User::where('username', 'ops01')->first();
    }

    private function kontrak(int $urut = 0): Kontrak
    {
        return Kontrak::where('status', 'Aktif')->orderBy('no_kontrak')->get()
            ->filter(fn ($k) => Fungsi::posisi($k, now()->toDateString())['disalurkan'])->values()[$urut];
    }

    private function isian(Kontrak $k, array $ubah = []): array
    {
        return $ubah + [
            'token' => (string) Str::uuid(), 'no_kontrak' => $k->no_kontrak, 'tanggal' => now()->toDateString(),
            'no_angsuran' => 1, 'jumlah' => '300.000', 'bayar' => 'Angsuran', 'pb' => 'BRI', 'no_referensi' => 'MUT-'.Str::random(6),
        ];
    }

    public function test_mitra_binaan_tidak_bisa_membuka_entry_cicilan(): void
    {
        $mitra = User::where('peran', User::MITRA)->first();
        $this->actingAs($mitra)->get('/cicilan')->assertForbidden();
        $this->actingAs($mitra)->post('/cicilan', [])->assertForbidden();
        $this->actingAs($mitra)->getJson('/cicilan/cari?q=a')->assertForbidden();
    }

    public function test_cari_mitra_dan_halaman_kontrak(): void
    {
        $k = $this->kontrak();
        $hasil = $this->actingAs($this->ops())->getJson('/cicilan/cari?q='.urlencode($k->nama_mitra))->assertOk()->json();
        $this->assertSame($k->no_kontrak, $hasil[0]['no_kontrak']);
        $this->assertArrayHasKey('kolektibilitas', $hasil[0]);

        $this->actingAs($this->ops())->get('/cicilan/tambah?kontrak='.$k->no_kontrak)->assertOk()
            ->assertSee('Pemilik')->assertSee('Jaminan')->assertSee('efektif/tahun')->assertSee('Cicilan/Bulan')
            ->assertSee('Simpan Data')->assertSee('Atur pokok dan jasa sendiri')->assertSee('Cicilan tercatat');
        $this->actingAs($this->ops())->get('/cicilan?kontrak='.$k->no_kontrak)->assertRedirect('/cicilan/tambah?kontrak='.$k->no_kontrak);
        $this->actingAs($this->ops())->get('/cicilan')->assertOk()->assertSee('Entry cicilan')->assertSee('Total diterima');
        $this->actingAs($this->ops())->get('/cicilan/tambah')->assertOk()->assertSee('Cari Mitra Binaan');
    }

    public function test_simpan_angsuran_pembagian_otomatis_dan_pb(): void
    {
        $k = $this->kontrak();
        $bagian = Fungsi::bagiCicilan($k, 30000000, now()->toDateString());

        $this->actingAs($this->ops())->post('/cicilan', $this->isian($k, ['pb' => 'Mandiri', 'no_angsuran' => 3, 'no_referensi' => 'MDR-1']))
            ->assertSessionHasNoErrors()->assertSessionHas('sorot');
        $j = Jurnal::with('detail')->latest('id')->first();
        $this->assertSame(3, $j->no_angsuran);
        $this->assertSame('Angsuran', $j->bayar);
        $this->assertSame('MDR-1', $j->no_referensi);
        $this->assertTrue($j->detail->contains(fn ($d) => $d->kode_akun === config('tjsl.akun.bank_mandiri') && Fungsi::sen($d->debet) === 30000000));
        $this->assertSame($bagian, array_intersect_key(Fungsi::rincianCicilan($j), $bagian));

        // Kas: no. referensi boleh kosong
        $this->actingAs($this->ops())->post('/cicilan', $this->isian($k, ['pb' => 'Kas', 'no_referensi' => '', 'jumlah' => '10.000']))->assertSessionHasNoErrors();
        $this->assertTrue(Jurnal::with('detail')->latest('id')->first()->detail->contains(fn ($d) => $d->kode_akun === config('tjsl.akun.kas')));
    }

    public function test_no_referensi_wajib_untuk_bank_dan_tidak_boleh_ganda(): void
    {
        $k = $this->kontrak();
        $this->actingAs($this->ops())->post('/cicilan', $this->isian($k, ['no_referensi' => '']))
            ->assertSessionHasErrors(['no_referensi' => 'No. referensi/mutasi bank wajib diisi untuk penerimaan lewat bank.']);

        $this->actingAs($this->ops())->post('/cicilan', $this->isian($k, ['no_referensi' => 'SAMA-01']))->assertSessionHasNoErrors();
        $jumlah = Jurnal::count();
        $this->actingAs($this->ops())->post('/cicilan', $this->isian($this->kontrak(1), ['no_referensi' => 'SAMA-01']))->assertSessionHasErrors('no_referensi');
        $this->assertSame($jumlah, Jurnal::count());

        // Token sama (tombol ditekan dua kali): tidak membuat jurnal kedua
        $isian = $this->isian($k, ['no_referensi' => 'DUA-KALI']);
        $this->actingAs($this->ops())->post('/cicilan', $isian)->assertSessionHasNoErrors();
        $jumlah = Jurnal::count();
        $this->actingAs($this->ops())->post('/cicilan', $isian)->assertSessionHasErrors('no_referensi');
        $this->assertSame($jumlah, Jurnal::count());
    }

    public function test_pokok_dan_jasa_manual(): void
    {
        $k = $this->kontrak();
        $this->actingAs($this->ops())->post('/cicilan', $this->isian($k, ['jumlah' => '100.000', 'manual' => 1, 'pokok' => '80.000', 'jasa' => '30.000']))
            ->assertSessionHasErrors(['pokok' => 'Pokok + jasa melebihi jumlah dibayar.']);
        $this->actingAs($this->ops())->post('/cicilan', $this->isian($k, ['jumlah' => '100.000', 'manual' => 1, 'pokok' => '70.000', 'jasa' => '20.000']))->assertSessionHasNoErrors();
        $this->assertSame(['jumlah' => 10000000, 'pokok' => 7000000, 'jasa' => 2000000, 'lebih' => 1000000], Fungsi::rincianCicilan(Jurnal::with('detail')->latest('id')->first()));
    }

    public function test_koreksi_membuat_pembalik_dan_jejak_audit_tanpa_mengubah_data_lama(): void
    {
        $k = $this->kontrak();
        $hariIni = now()->toDateString();
        $saldoAwal = Fungsi::posisi($k, $hariIni)['saldo_pokok'];

        $this->actingAs($this->ops())->post('/cicilan', $this->isian($k, ['jumlah' => '300.000', 'no_referensi' => 'KOR-1']))->assertSessionHasNoErrors();
        $lama = Jurnal::with('detail')->latest('id')->first();
        $barisLama = $lama->detail->map(fn ($d) => [$d->kode_akun, (string) $d->debet, (string) $d->kredit])->all();

        $koreksi = $this->isian($k, ['bayar' => 'Koreksi', 'id_koreksi' => $lama->id, 'jumlah' => '250.000', 'no_referensi' => 'KOR-1', 'alasan' => 'Salah ketik jumlah transfer']);

        // Alasan kosong ditolak; tidak perlu kata sandi
        $this->actingAs($this->ops())->post('/cicilan', ['alasan' => ''] + $koreksi)->assertSessionHasErrors('alasan');
        $this->assertSame(0, JejakAudit::count());

        // Berhasil: no. referensi yang sama boleh dipakai koreksinya sendiri
        $this->actingAs($this->ops())->post('/cicilan', $koreksi)->assertSessionHasNoErrors();
        $pembalik = Jurnal::with('detail')->where('bayar', 'Pembalik')->where('id_koreksi', $lama->id)->firstOrFail();
        $baru = Jurnal::with('detail')->where('bayar', 'Koreksi')->where('id_koreksi', $lama->id)->firstOrFail();

        // Data lama tidak berubah
        $this->assertSame($barisLama, $lama->fresh('detail')->detail->map(fn ($d) => [$d->kode_akun, (string) $d->debet, (string) $d->kredit])->all());
        $this->assertSame(-30000000, Fungsi::rincianCicilan($pembalik)['jumlah']);
        $this->assertSame(25000000, Fungsi::rincianCicilan($baru)['jumlah']);
        $this->assertSame($lama->tanggal->toDateString(), $pembalik->tanggal->toDateString());

        // Saldo = seolah-olah hanya cicilan yang benar yang tercatat
        $this->assertSame($saldoAwal - Fungsi::rincianCicilan($baru)['pokok'], Fungsi::posisi($k->fresh(), $hariIni)['saldo_pokok']);

        // Jejak audit
        $audit = JejakAudit::firstOrFail();
        $this->assertSame($this->ops()->id, $audit->id_pengguna);
        $this->assertSame('Salah ketik jumlah transfer', $audit->alasan);
        $this->assertSame(30000000, $audit->data_sebelum['jumlah']);
        $this->assertSame(25000000, $audit->data_sesudah['jumlah']);
        $this->assertSame($pembalik->no_bukti, $audit->data_sesudah['no_bukti_pembalik']);

        // Tidak bisa dikoreksi dua kali; pembalik tidak bisa dikoreksi
        $this->actingAs($this->ops())->post('/cicilan', $this->isian($k, ['bayar' => 'Koreksi', 'id_koreksi' => $lama->id, 'alasan' => 'Koreksi kedua kali']))->assertSessionHasErrors('id_koreksi');
        $this->actingAs($this->ops())->post('/cicilan', $this->isian($k, ['bayar' => 'Koreksi', 'id_koreksi' => $pembalik->id, 'alasan' => 'Koreksi jurnal pembalik']))->assertSessionHasErrors('id_koreksi');

        // Tabel hasil: lencana Koreksi dan Dikoreksi; rekap per periode bersih
        $this->actingAs($this->ops())->get('/cicilan/tambah?kontrak='.$k->no_kontrak)->assertSee('Koreksi')->assertSee('Dikoreksi');
        $this->actingAs($this->ops())->get('/kartu-piutang?kontrak='.$k->no_kontrak)->assertOk()->assertSee('Pembalik koreksi');
    }

    public function test_konfirmasi_mitra_dipakai_dan_ditandai_diterima(): void
    {
        $mitra = User::where('peran', User::MITRA)->get()->first(fn ($m) => $m->kontrak && Fungsi::posisi($m->kontrak, now()->toDateString())['disalurkan']);
        $k = $mitra->kontrak;
        $kf = Konfirmasi::create(['id_user' => $mitra->id, 'angsuran_ke' => 2, 'tanggal_bayar' => now()->toDateString(), 'jumlah' => 150000, 'nama_pengirim' => 'Uji', 'bank_pengirim' => 'BRI', 'status' => 'Menunggu', 'file_bukti' => 'uji/bukti.png', 'token' => (string) Str::uuid()]);

        $this->actingAs($this->ops())->get('/cicilan/tambah?kontrak='.$k->no_kontrak)->assertSee('Ada konfirmasi pembayaran dari mitra')->assertSee('Gunakan data ini');

        $this->actingAs($this->ops())->post('/cicilan', $this->isian($k, ['id_konfirmasi' => $kf->id, 'jumlah' => '150.000', 'no_angsuran' => 2, 'no_referensi' => 'KF-1']))->assertSessionHasNoErrors();
        $kf->refresh();
        $this->assertSame('Diterima', $kf->status);
        $this->assertNotNull($kf->id_jurnal);
        $this->assertSame('konfirmasi:'.$kf->id, Jurnal::find($kf->id_jurnal)->referensi);
        $this->actingAs($this->ops())->get('/cicilan/tambah?kontrak='.$k->no_kontrak)->assertDontSee('Ada konfirmasi pembayaran dari mitra');

        // Konfirmasi yang sudah diproses tidak bisa dipakai lagi
        $this->actingAs($this->ops())->post('/cicilan', $this->isian($k, ['id_konfirmasi' => $kf->id]))->assertSessionHasErrors('id_konfirmasi');
    }
}
