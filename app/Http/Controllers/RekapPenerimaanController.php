<?php

namespace App\Http\Controllers;

use App\Models\Jurnal;
use App\Support\Fungsi;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menu Rekap Penerimaan (Transaksi): rekap uang angsuran yang diterima dari Mitra Binaan,
 * dengan filter bulanan (rincian per transaksi) atau tahunan (ringkasan per bulan).
 */
class RekapPenerimaanController extends Controller
{
    public function index(Request $request): View|StreamedResponse
    {
        $data = $request->validate([
            'mode' => ['nullable', 'in:bulanan,tahunan'],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'bulan' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);
        $mode = $data['mode'] ?? 'bulanan';
        $tahun = (int) ($data['tahun'] ?? now()->year);
        $bulan = (int) ($data['bulan'] ?? now()->month);

        $dari = $mode === 'tahunan' ? Carbon::create($tahun, 1, 1) : Carbon::create($tahun, $bulan, 1);
        $sampai = $mode === 'tahunan' ? $dari->copy()->endOfYear() : $dari->copy()->endOfMonth();
        $judulPeriode = $mode === 'tahunan' ? 'Tahun '.$tahun : Fungsi::tanggal($dari, 'F Y');

        $transaksi = $this->transaksi($dari->toDateString(), $sampai->toDateString());
        $total = [
            'pokok' => $transaksi->sum('pokok'), 'jasa' => $transaksi->sum('jasa'),
            'lebih' => $transaksi->sum('lebih'), 'jumlah' => $transaksi->sum('jumlah'),
            'transaksi' => $transaksi->count(), 'mitra' => $transaksi->pluck('no_kontrak')->filter()->unique()->count(),
        ];

        // Tahunan: satu baris per bulan Januari s.d. Desember
        $perBulan = collect(range(1, 12))->map(function (int $b) use ($transaksi, $tahun) {
            $isi = $transaksi->filter(fn ($t) => (int) $t['tanggal']->month === $b);

            return [
                'bulan' => $b, 'nama' => Fungsi::tanggal(Carbon::create($tahun, $b, 1), 'F'),
                'transaksi' => $isi->count(), 'mitra' => $isi->pluck('no_kontrak')->filter()->unique()->count(),
                'pokok' => $isi->sum('pokok'), 'jasa' => $isi->sum('jasa'), 'lebih' => $isi->sum('lebih'), 'jumlah' => $isi->sum('jumlah'),
            ];
        });

        if ($request->query('unduh') === 'excel') {
            return $this->excel($mode, $judulPeriode, $transaksi, $perBulan, $total);
        }

        return view('rekap-penerimaan', compact('mode', 'tahun', 'bulan', 'judulPeriode', 'transaksi', 'perBulan', 'total'));
    }

    /** Setiap jurnal angsuran = satu penerimaan, dipecah pokok, jasa, dan kelebihan bayar. */
    private function transaksi(string $dari, string $sampai): Collection
    {
        $akun = config('tjsl.akun');

        return Jurnal::query()
            ->where('jenis', 'Angsuran')
            ->whereBetween('tanggal', [$dari, $sampai])
            ->with(['detail', 'kontrak'])
            ->orderBy('tanggal')->orderBy('id')
            ->get()
            ->map(fn (Jurnal $j) => [
                'tanggal' => $j->tanggal,
                'no_bukti' => $j->no_bukti,
                'no_kontrak' => $j->no_kontrak,
                'nama' => $j->kontrak?->nama_mitra,
                'wilayah' => $j->kontrak?->kabupaten,
                'jumlah' => $j->detail->sum(fn ($d) => Fungsi::sen($d->debet)),
                'pokok' => $j->detail->where('kode_akun', $akun['piutang'])->sum(fn ($d) => Fungsi::sen($d->kredit)),
                'jasa' => $j->detail->where('kode_akun', $akun['pendapatan_jasa'])->sum(fn ($d) => Fungsi::sen($d->kredit)),
                'lebih' => $j->detail->where('kode_akun', $akun['lebih_bayar'])->sum(fn ($d) => Fungsi::sen($d->kredit)),
            ]);
    }

    private function excel(string $mode, string $judulPeriode, Collection $transaksi, Collection $perBulan, array $total): StreamedResponse
    {
        $judul = ['REKAP PENERIMAAN ANGSURAN MITRA BINAAN', 'Unit TJSL PT INTI (Persero) · '.$judulPeriode];
        $baris = $mode === 'tahunan'
            ? [
                ...$perBulan->map(fn ($r) => [$r['nama'], $r['transaksi'], $r['mitra'], Fungsi::rp($r['pokok']), Fungsi::rp($r['jasa']), Fungsi::rp($r['lebih']), Fungsi::rp($r['jumlah'])])->all(),
                ['sel' => ['Jumlah', $total['transaksi'], $total['mitra'], Fungsi::rp($total['pokok']), Fungsi::rp($total['jasa']), Fungsi::rp($total['lebih']), Fungsi::rp($total['jumlah'])], 'gaya' => 'total'],
            ]
            : [
                ...$transaksi->map(fn ($t) => [$t['tanggal']->format('d/m/Y'), $t['no_bukti'], (string) $t['no_kontrak'], (string) $t['nama'], (string) $t['wilayah'],
                    Fungsi::rp($t['pokok']), Fungsi::rp($t['jasa']), Fungsi::rp($t['lebih']), Fungsi::rp($t['jumlah'])])->all(),
                ['sel' => ['Jumlah', '', '', '', '', Fungsi::rp($total['pokok']), Fungsi::rp($total['jasa']), Fungsi::rp($total['lebih']), Fungsi::rp($total['jumlah'])], 'gaya' => 'total'],
            ];

        return Fungsi::excel('Rekap Penerimaan '.$judulPeriode, [[
            'nama' => 'Rekap Penerimaan', 'judul' => $judul,
            'kolom' => $mode === 'tahunan'
                ? ['Bulan', 'Jumlah transaksi', 'Jumlah mitra', 'Pokok', 'Jasa', 'Lebih bayar', 'Jumlah diterima']
                : ['Tanggal', 'No bukti', 'NK', 'Nama', 'Kabupaten/kota', 'Pokok', 'Jasa', 'Lebih bayar', 'Jumlah diterima'],
            'baris' => $baris,
        ]]);
    }
}
