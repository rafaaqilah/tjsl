<?php

namespace Tests\Feature;

use App\Domain\Uang;
use App\Enums\StatusVerifikasi;
use App\Models\Angsuran;
use App\Models\JurnalDetail;
use App\Models\JurnalUmum;
use App\Models\Notifikasi;
use Tests\TestCase;

class VerifikasiKonfirmasiTest extends TestCase
{
    use DataIlustrasi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataIlustrasi();
    }

    private function terima(int $id, string $referensi = 'REF-UJI-001', string $kontrak = 'PK5108'): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->pengguna('ops01'))->post("/tjsl/verifikasi/{$id}/terima", [
            'no_kontrak' => $kontrak,
            'referensi_mutasi' => $referensi,
            'tanggal_mutasi' => now()->toDateString(),
        ]);
    }

    public function test_terima_mencatat_angsuran_alokasi_dan_jurnal_seimbang(): void
    {
        $konfirmasi = $this->konfirmasiMenungguTedi();

        $this->terima($konfirmasi->id_konfirmasi)
            ->assertRedirect(route('tjsl.verifikasi.index'))
            ->assertSessionHas('status');

        $konfirmasi->refresh();
        $this->assertSame(StatusVerifikasi::Diterima, $konfirmasi->status_verifikasi);
        $this->assertSame('REF-UJI-001', $konfirmasi->referensi_mutasi);

        $angsuran = Angsuran::query()->where('id_konfirmasi', $konfirmasi->id_konfirmasi)->firstOrFail();
        $this->assertSame('PK5108', $angsuran->no_kontrak);
        $this->assertSame('1120000.00', $angsuran->jumlah);

        // Tedi menunggak: jasa tunggakan + jasa berjalan didahulukan sebelum pokok.
        $jasaDulu = $angsuran->alokasi()->orderBy('id_alokasi')->first();
        $this->assertSame('jasa', $jasaDulu->komponen->value);
        $this->assertSame(
            Uang::keSen($angsuran->jumlah),
            Uang::keSen($angsuran->pokok) + Uang::keSen($angsuran->jasa) + Uang::keSen($angsuran->lebih_bayar),
        );

        $jurnal = JurnalUmum::query()->findOrFail($angsuran->no_bukti);
        $debet = 0;
        $kredit = 0;
        foreach ($jurnal->detail as $d) {
            $debet += Uang::keSen($d->debet);
            $kredit += Uang::keSen($d->kredit);
        }
        $this->assertSame($debet, $kredit);
        $this->assertSame(Uang::keSen($angsuran->jumlah), $debet);

        $this->assertSame(0, Notifikasi::query()
            ->where('referensi_id', (string) $konfirmasi->id_konfirmasi)
            ->whereNull('dibaca_pada')
            ->count());
    }

    public function test_terima_dua_kali_tidak_menggandakan_angsuran_maupun_jurnal(): void
    {
        $konfirmasi = $this->konfirmasiMenungguTedi();
        $angsuranSebelum = Angsuran::query()->count();
        $jurnalSebelum = JurnalUmum::query()->count();

        $this->terima($konfirmasi->id_konfirmasi)->assertSessionHasNoErrors();
        $this->terima($konfirmasi->id_konfirmasi)->assertSessionHasNoErrors();

        $this->assertSame($angsuranSebelum + 1, Angsuran::query()->count());
        $this->assertSame($jurnalSebelum + 1, JurnalUmum::query()->count());
    }

    public function test_referensi_mutasi_yang_sudah_dipakai_ditolak(): void
    {
        $konfirmasi = $this->konfirmasiMenungguTedi();
        $referensiLama = Angsuran::query()->where('no_kontrak', 'PK5108')->value('referensi_mutasi');

        $this->from("/tjsl/verifikasi/{$konfirmasi->id_konfirmasi}")
            ->terima($konfirmasi->id_konfirmasi, $referensiLama)
            ->assertSessionHas('error');

        $this->assertSame(StatusVerifikasi::MenungguVerifikasi, $konfirmasi->refresh()->status_verifikasi);
        $this->assertNull($konfirmasi->angsuran()->first());
    }

    public function test_kontrak_milik_mitra_lain_ditolak(): void
    {
        $konfirmasi = $this->konfirmasiMenungguTedi();

        $this->terima($konfirmasi->id_konfirmasi, 'REF-UJI-002', 'PK5089')
            ->assertSessionHas('error', 'Kontrak yang dipilih bukan milik mitra pengirim konfirmasi.');

        $this->assertSame(StatusVerifikasi::MenungguVerifikasi, $konfirmasi->refresh()->status_verifikasi);
    }

    public function test_tolak_wajib_alasan_dan_tidak_membuat_angsuran(): void
    {
        $konfirmasi = $this->konfirmasiMenungguTedi();
        $ops = $this->pengguna('ops01');
        $angsuranSebelum = Angsuran::query()->count();

        $this->actingAs($ops)
            ->post("/tjsl/verifikasi/{$konfirmasi->id_konfirmasi}/tolak", ['alasan_penolakan' => ''])
            ->assertSessionHasErrors('alasan_penolakan');

        $this->actingAs($ops)
            ->post("/tjsl/verifikasi/{$konfirmasi->id_konfirmasi}/tolak", [
                'alasan_penolakan' => 'Nominal pada bukti tidak ada di mutasi VA.',
            ])
            ->assertRedirect(route('tjsl.verifikasi.index'));

        $konfirmasi->refresh();
        $this->assertSame(StatusVerifikasi::Ditolak, $konfirmasi->status_verifikasi);
        $this->assertSame('Nominal pada bukti tidak ada di mutasi VA.', $konfirmasi->alasan_penolakan);
        $this->assertSame($angsuranSebelum, Angsuran::query()->count());
    }

    public function test_konfirmasi_yang_sudah_diterima_tidak_bisa_ditolak(): void
    {
        $konfirmasi = $this->konfirmasiMenungguTedi();
        $this->terima($konfirmasi->id_konfirmasi)->assertSessionHasNoErrors();

        $this->actingAs($this->pengguna('ops01'))
            ->post("/tjsl/verifikasi/{$konfirmasi->id_konfirmasi}/tolak", [
                'alasan_penolakan' => 'Mencoba menolak setelah diterima.',
            ])
            ->assertSessionHas('error', 'Konfirmasi yang sudah Diterima tidak dapat ditolak.');

        $this->assertSame(StatusVerifikasi::Diterima, $konfirmasi->refresh()->status_verifikasi);
    }

    public function test_angsuran_manual_wajib_referensi_unik_dan_jurnal_seimbang(): void
    {
        $ops = $this->pengguna('ops01');
        $data = [
            'no_kontrak' => 'PK5112',
            'nominal' => '1090000',
            'tanggal_mutasi' => now()->toDateString(),
            'referensi_mutasi' => 'REF-MANUAL-001',
            'pembayaran_bank' => 'Bank Ilustrasi',
            'keterangan' => 'Transfer VA tanpa konfirmasi mitra.',
        ];

        $this->actingAs($ops)->post('/tjsl/angsuran/manual', $data)->assertSessionHasNoErrors();
        $this->actingAs($ops)->post('/tjsl/angsuran/manual', $data)
            ->assertSessionHasErrors(['referensi_mutasi' => 'Referensi mutasi ini sudah dipakai untuk angsuran lain.']);

        $this->assertSame(1, Angsuran::query()->where('referensi_mutasi', 'REF-MANUAL-001')->count());

        $this->assertSame(
            Uang::dariAgregat(JurnalDetail::query()->sum('debet')),
            Uang::dariAgregat(JurnalDetail::query()->sum('kredit')),
        );
    }
}
