<?php

namespace Database\Seeders;

use App\Enums\StatusVerifikasi;
use App\Enums\SumberAngsuran;
use App\Models\KonfirmasiPembayaran;
use App\Models\KontrakPinjaman;
use App\Models\User;
use App\Services\NotifikasiService;
use App\Services\PencatatanAngsuranService;
use App\Services\VerifikasiKonfirmasiService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Transaksi angsuran ILUSTRASI. Semua angsuran dicatat lewat service yang sama dengan
 * aplikasi (konfirmasi -> verifikasi -> alokasi -> jurnal), sehingga data seeder mematuhi
 * aturan alokasi dan jurnal seimbang.
 *
 * Hasil per 30 November 2026:
 * - PK5089 Neni  : 11 angsuran tepat waktu (1 di antaranya dicatat manual tanpa konfirmasi) -> Lancar
 * - PK5108 Tedi  : 4 angsuran penuh, 1 kurang bayar Rp500.000, 1 konfirmasi Ditolak,
 *                  1 konfirmasi Menunggu Verifikasi (Desember) -> menunggak 5 jadwal
 * - PK5112 Dasep : 4 angsuran penuh, lalu Rp2.500.000 pada Oktober -> lebih bayar menutup
 *                  jadwal November dan sebagian jadwal Desember -> Lancar
 */
class TransaksiAngsuranSeeder extends Seeder
{
    /** PNG 1x1 piksel sebagai pengganti bukti transfer (ilustrasi). */
    private const BUKTI_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    public function __construct(
        private readonly VerifikasiKonfirmasiService $verifikasi,
        private readonly PencatatanAngsuranService $pencatatan,
        private readonly NotifikasiService $notifikasi,
    ) {
    }

    public function run(): void
    {
        $ops = User::where('username', 'ops01')->firstOrFail();

        $this->neni($ops);
        $this->tedi($ops);
        $this->dasep($ops);
    }

    private function neni(User $ops): void
    {
        $kontrak = KontrakPinjaman::findOrFail('PK5089');

        for ($bulan = 1; $bulan <= 11; $bulan++) {
            $tanggal = sprintf('2026-%02d-10', $bulan);

            if ($bulan === 6) {
                $this->pencatatan->catat($kontrak, [
                    'nominal' => '1060000.00',
                    'tanggal' => $tanggal,
                    'referensi_mutasi' => $this->referensi($kontrak, $tanggal),
                    'tanggal_mutasi' => $tanggal,
                    'pembayaran_bank' => 'Bank Ilustrasi',
                    'keterangan' => 'Transfer VA tanpa konfirmasi mitra (ilustrasi jalur manual)',
                ], SumberAngsuran::Manual, null, $ops);

                continue;
            }

            $this->konfirmasiDiterima($kontrak, $tanggal, '1060000.00', $ops);
        }
    }

    private function tedi(User $ops): void
    {
        $kontrak = KontrakPinjaman::findOrFail('PK5108');

        foreach (['2026-03-10', '2026-04-10', '2026-05-10', '2026-06-10'] as $tanggal) {
            $this->konfirmasiDiterima($kontrak, $tanggal, '1120000.00', $ops);
        }

        $this->konfirmasiDiterima($kontrak, '2026-07-10', '500000.00', $ops);

        $ditolak = $this->buatKonfirmasi($kontrak, '2026-08-12', '1120000.00');
        $this->verifikasi->tolak(
            $ditolak->id_konfirmasi,
            'Ilustrasi: nominal dan tanggal pada bukti tidak ditemukan di mutasi rekening VA.',
            $ops,
        );

        $this->buatKonfirmasi($kontrak, '2026-12-08', '1120000.00');
    }

    private function dasep(User $ops): void
    {
        $kontrak = KontrakPinjaman::findOrFail('PK5112');

        foreach (['2026-06-10', '2026-07-10', '2026-08-10', '2026-09-10'] as $tanggal) {
            $this->konfirmasiDiterima($kontrak, $tanggal, '1090000.00', $ops);
        }

        $this->konfirmasiDiterima($kontrak, '2026-10-09', '2500000.00', $ops);
    }

    private function konfirmasiDiterima(KontrakPinjaman $kontrak, string $tanggal, string $jumlah, User $ops): void
    {
        $konfirmasi = $this->buatKonfirmasi($kontrak, $tanggal, $jumlah);

        $this->verifikasi->terima($konfirmasi->id_konfirmasi, [
            'no_kontrak' => $kontrak->no_kontrak,
            'referensi_mutasi' => $this->referensi($kontrak, $tanggal),
            'tanggal_mutasi' => $tanggal,
        ], $ops);
    }

    private function buatKonfirmasi(KontrakPinjaman $kontrak, string $tanggal, string $jumlah): KonfirmasiPembayaran
    {
        $mitraUser = User::where('id_mitra', $kontrak->id_mitra)->firstOrFail();
        $isi = base64_decode(self::BUKTI_PNG);
        $path = substr($tanggal, 0, 4).'/'.substr($tanggal, 5, 2).'/'.Str::uuid().'.png';

        Storage::disk(config('tjsl.bukti_pembayaran.disk'))->put($path, $isi);

        $konfirmasi = KonfirmasiPembayaran::create([
            'id_mitra' => $kontrak->id_mitra,
            'id_user' => $mitraUser->id_user,
            'tanggal' => $tanggal,
            'jumlah' => $jumlah,
            'pembayaran_bank' => 'Bank Ilustrasi',
            'bukti_transfer' => $path,
            'bukti_mime' => 'image/png',
            'bukti_ukuran' => strlen($isi),
            'token_kirim' => (string) Str::uuid(),
            'status_verifikasi' => StatusVerifikasi::MenungguVerifikasi->value,
        ]);

        $this->notifikasi->konfirmasiBaru($konfirmasi);

        return $konfirmasi;
    }

    private function referensi(KontrakPinjaman $kontrak, string $tanggal): string
    {
        return 'ILUS-'.$kontrak->no_kontrak.'-'.str_replace('-', '', $tanggal);
    }
}
