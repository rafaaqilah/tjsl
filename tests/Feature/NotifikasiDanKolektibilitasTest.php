<?php

namespace Tests\Feature;

use App\Enums\StatusKolektibilitas;
use App\Models\Kolektibilitas;
use App\Models\Notifikasi;
use App\Models\Proposal;
use App\Models\SuratTagih;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Livewire\Livewire;
use App\Livewire\NotifikasiBadge;
use Tests\TestCase;

class NotifikasiDanKolektibilitasTest extends TestCase
{
    use DataIlustrasi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataIlustrasi();
    }

    public function test_polling_mengembalikan_jumlah_dan_notifikasi_baru_saja(): void
    {
        $ops = $this->pengguna('ops01');

        $awal = $this->actingAs($ops)->getJson('/tjsl/notifikasi/ringkas')->assertOk()->json();
        $this->assertSame(2, $awal['jumlah']);

        $this->actingAs($this->pengguna('PK5089'))->post('/mitra/konfirmasi', [
            'tanggal' => now()->toDateString(),
            'jumlah' => '1060000',
            'pembayaran_bank' => 'Bank Ilustrasi',
            'bukti' => UploadedFile::fake()->image('b.png')->size(100),
            'token_kirim' => (string) Str::uuid(),
        ])->assertSessionHasNoErrors();

        $berikut = $this->actingAs($ops)
            ->getJson('/tjsl/notifikasi/ringkas?setelah='.$awal['id_terakhir'])
            ->assertOk()
            ->json();

        $this->assertSame(3, $berikut['jumlah']);
        $this->assertCount(1, $berikut['baru']);
        $this->assertSame('Konfirmasi pembayaran baru', $berikut['baru'][0]['judul']);
    }

    public function test_notifikasi_orang_lain_tidak_bisa_ditandai(): void
    {
        $milikOps = Notifikasi::query()->where('id_user', $this->pengguna('ops01')->id_user)->firstOrFail();

        $this->actingAs($this->pengguna('akt01'))
            ->postJson("/tjsl/notifikasi/{$milikOps->id_notifikasi}/baca")
            ->assertForbidden();
    }

    public function test_komponen_livewire_badge_menampilkan_jumlah_dan_bisa_tandai_semua(): void
    {
        $this->actingAs($this->pengguna('ops01'));

        Livewire::test(NotifikasiBadge::class)
            ->assertSet('jumlah', 2)
            ->call('bacaSemua')
            ->assertSet('jumlah', 0);
    }

    public function test_hitung_ulang_kolektibilitas_tidak_menimpa_penetapan_manual(): void
    {
        $akt = $this->pengguna('akt01');
        $tedi = Kolektibilitas::query()->where('no_kontrak', 'PK5108')->periode(2026, 11)->firstOrFail();
        $this->assertSame(StatusKolektibilitas::Diragukan, $tedi->status_sistem);

        $this->actingAs($akt)
            ->put("/tjsl/kolektibilitas/{$tedi->id_kolektibilitas}", ['status_kolek' => 'Macet'])
            ->assertSessionHasErrors('alasan_penetapan');

        $this->actingAs($akt)
            ->put("/tjsl/kolektibilitas/{$tedi->id_kolektibilitas}", [
                'status_kolek' => 'Macet',
                'alasan_penetapan' => 'Usaha berhenti beroperasi menurut kunjungan lapangan.',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($akt)
            ->post('/tjsl/kolektibilitas/hitung', ['tahun' => 2026, 'bulan' => 11])
            ->assertSessionHasNoErrors();

        $tedi->refresh();
        $this->assertSame(StatusKolektibilitas::Macet, $tedi->status_kolek);
        $this->assertSame(StatusKolektibilitas::Diragukan, $tedi->status_sistem);
    }

    public function test_staf_operasional_tidak_boleh_menghitung_kolektibilitas(): void
    {
        $this->actingAs($this->pengguna('ops01'))
            ->post('/tjsl/kolektibilitas/hitung', ['tahun' => 2026, 'bulan' => 11])
            ->assertForbidden();
    }

    public function test_surat_tagih_hanya_untuk_kontrak_bertunggakan_dan_nomor_unik(): void
    {
        $ops = $this->pengguna('ops01');
        $tedi = Kolektibilitas::query()->where('no_kontrak', 'PK5108')->periode(2026, 11)->firstOrFail();
        $neni = Kolektibilitas::query()->where('no_kontrak', 'PK5089')->periode(2026, 11)->firstOrFail();

        $this->actingAs($ops)->post('/tjsl/surat-tagih', [
            'id_kolektibilitas' => $neni->id_kolektibilitas,
            'no_surat' => 'UJI/ST/001',
            'tanggal_surat' => now()->toDateString(),
        ])->assertSessionHas('error');

        $this->actingAs($ops)->post('/tjsl/surat-tagih', [
            'id_kolektibilitas' => $tedi->id_kolektibilitas,
            'no_surat' => 'ILUS/ST/2026/001',
            'tanggal_surat' => now()->toDateString(),
        ])->assertSessionHasErrors('no_surat');

        $this->actingAs($ops)->post('/tjsl/surat-tagih', [
            'id_kolektibilitas' => $tedi->id_kolektibilitas,
            'no_surat' => 'UJI/ST/002',
            'tanggal_surat' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, SuratTagih::query()->where('no_kontrak', 'PK5108')->count());
    }

    public function test_manager_menilai_kelayakan_hanya_proposal_yang_sudah_disurvei(): void
    {
        $manager = $this->pengguna('manager01');
        $sudahDinilai = Proposal::query()->firstOrFail();

        $this->actingAs($manager)->put("/tjsl/kelayakan/{$sudahDinilai->id_proposal}", [
            'hasil_kelayakan' => 'Layak',
            'catatan_kelayakan' => 'Catatan penilaian ulang.',
        ])->assertSessionHas('error');

        $this->actingAs($this->pengguna('akt01'))->put("/tjsl/kelayakan/{$sudahDinilai->id_proposal}", [
            'hasil_kelayakan' => 'Layak',
            'catatan_kelayakan' => 'Bukan Manager.',
        ])->assertForbidden();
    }
}
