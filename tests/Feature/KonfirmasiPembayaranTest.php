<?php

namespace Tests\Feature;

use App\Enums\StatusVerifikasi;
use App\Models\KonfirmasiPembayaran;
use App\Models\Notifikasi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class KonfirmasiPembayaranTest extends TestCase
{
    use DataIlustrasi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataIlustrasi();
    }

    /**
     * @return array<string, mixed>
     */
    private function formulir(array $ubah = []): array
    {
        return array_merge([
            'tanggal' => now()->toDateString(),
            'jumlah' => '1060000',
            'pembayaran_bank' => 'Bank Ilustrasi',
            'bukti' => UploadedFile::fake()->image('bukti.jpg', 600, 800)->size(300),
            'token_kirim' => (string) Str::uuid(),
        ], $ubah);
    }

    public function test_mitra_mengirim_konfirmasi_tanpa_no_kontrak_dan_staf_operasional_mendapat_notifikasi(): void
    {
        $mitra = $this->pengguna('PK5089');

        $this->actingAs($mitra)
            ->post('/mitra/konfirmasi', $this->formulir())
            ->assertRedirect(route('mitra.konfirmasi.index'))
            ->assertSessionHas('status');

        $konfirmasi = KonfirmasiPembayaran::query()->latest('id_konfirmasi')->firstOrFail();

        $this->assertSame('MB-0001', $konfirmasi->id_mitra);
        $this->assertSame(StatusVerifikasi::MenungguVerifikasi, $konfirmasi->status_verifikasi);
        $this->assertArrayNotHasKey('no_kontrak', $konfirmasi->getAttributes());
        Storage::disk('bukti')->assertExists($konfirmasi->bukti_transfer);
        $this->assertFalse(Storage::disk('public')->exists($konfirmasi->bukti_transfer));

        $this->assertDatabaseHas('notifikasi', [
            'id_user' => $this->pengguna('ops01')->id_user,
            'tipe' => Notifikasi::TIPE_KONFIRMASI_BARU,
            'referensi_id' => (string) $konfirmasi->id_konfirmasi,
            'dibaca_pada' => null,
        ]);
    }

    public function test_kiriman_ganda_dengan_token_sama_hanya_menghasilkan_satu_konfirmasi(): void
    {
        $mitra = $this->pengguna('PK5089');
        $token = (string) Str::uuid();
        $sebelum = KonfirmasiPembayaran::query()->count();

        $this->actingAs($mitra)->post('/mitra/konfirmasi', $this->formulir(['token_kirim' => $token]))->assertSessionHasNoErrors();
        $this->actingAs($mitra)->post('/mitra/konfirmasi', $this->formulir(['token_kirim' => $token]))->assertSessionHasNoErrors();

        $this->assertSame($sebelum + 1, KonfirmasiPembayaran::query()->count());
        $this->assertSame(1, KonfirmasiPembayaran::query()->where('token_kirim', $token)->count());

        // Kiriman kedua tidak meninggalkan berkas yatim di disk bukti.
        $this->assertCount(KonfirmasiPembayaran::query()->count(), Storage::disk('bukti')->allFiles());
    }

    public function test_konfirmasi_kembar_yang_masih_menunggu_ditolak(): void
    {
        $mitra = $this->pengguna('PK5089');

        $this->actingAs($mitra)->post('/mitra/konfirmasi', $this->formulir())->assertSessionHasNoErrors();

        $this->actingAs($mitra)
            ->from('/mitra/konfirmasi/buat')
            ->post('/mitra/konfirmasi', $this->formulir())
            ->assertRedirect('/mitra/konfirmasi/buat')
            ->assertSessionHas('error', 'Konfirmasi dengan tanggal dan nominal yang sama masih menunggu verifikasi.');
    }

    public function test_bukti_lebih_dari_2_mb_ditolak(): void
    {
        $this->actingAs($this->pengguna('PK5089'))
            ->post('/mitra/konfirmasi', $this->formulir([
                'bukti' => UploadedFile::fake()->create('bukti.pdf', 2049, 'application/pdf'),
            ]))
            ->assertSessionHasErrors(['bukti' => 'Ukuran bukti transfer maksimal 2 MB.']);
    }

    public function test_bukti_selain_jpg_png_pdf_ditolak(): void
    {
        $this->actingAs($this->pengguna('PK5089'))
            ->post('/mitra/konfirmasi', $this->formulir([
                'bukti' => UploadedFile::fake()->create('bukti.exe', 10, 'application/x-msdownload'),
            ]))
            ->assertSessionHasErrors('bukti');
    }

    public function test_tanggal_transfer_di_masa_depan_ditolak(): void
    {
        $this->actingAs($this->pengguna('PK5089'))
            ->post('/mitra/konfirmasi', $this->formulir(['tanggal' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors('tanggal');
    }

    public function test_bukti_hanya_bisa_dibuka_pemilik_dan_petugas(): void
    {
        $konfirmasiTedi = $this->konfirmasiMenungguTedi();
        $url = "/bukti-pembayaran/{$konfirmasiTedi->id_konfirmasi}";

        $this->actingAs($this->pengguna('PK5089'))->get($url)->assertForbidden();
        $this->actingAs($this->pengguna('admin01'))->get($url)->assertForbidden();

        $this->actingAs($this->pengguna('PK5108'))->get($url)
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($this->pengguna('ops01'))->get($url)->assertOk();
        $this->actingAs($this->pengguna('manager01'))->get($url)->assertOk();
    }
}
