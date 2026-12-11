<?php

namespace App\Http\Controllers;

use App\Models\Kontrak;
use App\Support\Fungsi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu Kartu Piutang: daftar piutang per Mitra Binaan (dengan filter) dan kartu piutang
 * per kontrak yang bisa dicetak. Dihitung langsung dari jurnal.
 */
class KartuPiutangController extends Controller
{
    public function index(Request $request): View|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        $filter = $request->validate([
            'tanggal' => ['nullable', 'date'],
            'cari' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', Rule::in(array_keys(config('tjsl.wilayah')))],
            'kabupaten' => ['nullable', 'string', 'max:60'],
            'sektor' => ['nullable', Rule::in(config('tjsl.sektor'))],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'kolektibilitas' => ['nullable', Rule::in([...array_keys(config('tjsl.kolektibilitas')), 'Lunas', 'Belum Disalurkan'])],
            'kontrak' => ['nullable', 'string', 'max:30'],
        ]);
        $tanggal = $filter['tanggal'] ?? now()->toDateString();

        if (! empty($filter['kontrak'])) {
            $kontrak = Kontrak::with(['jaminan', 'penagihan'])->findOrFail($filter['kontrak']);
            if ($request->query('unduh') === 'excel') {
                return $this->excelKartu(Fungsi::kartuPiutang($kontrak, $tanggal), $tanggal);
            }

            return view('kartu-piutang', [
                'kartu' => Fungsi::kartuPiutang($kontrak, $tanggal),
                'tanggal' => $tanggal,
                'filter' => $filter,
            ]);
        }

        $daftar = Fungsi::daftarPosisi($tanggal, $filter);
        if ($request->query('unduh') === 'excel') {
            return Fungsi::excel('Daftar Kartu Piutang '.$tanggal, [[
                'nama' => 'Kartu Piutang',
                'judul' => ['DAFTAR PIUTANG MITRA BINAAN', 'Per '.Fungsi::tanggal($tanggal, 'd F Y').' · Unit TJSL PT INTI (Persero)'],
                'kolom' => ['NK', 'Nama', 'Usaha', 'Kabupaten/kota', 'Provinsi', 'Sektor', 'Thn', 'Mulai cicil', 'Pinjaman pokok', 'Pinjaman jasa', 'Angsuran pokok', 'Angsuran jasa', 'Saldo pokok', 'Saldo jasa', 'Saldo jumlah', 'Tunggakan', 'Telat (hari)', 'Kolektibilitas', 'Telepon'],
                'baris' => $daftar->map(fn ($b) => [$b['kontrak']->no_kontrak, $b['kontrak']->nama_mitra, $b['kontrak']->nama_usaha, $b['kontrak']->kabupaten, $b['kontrak']->provinsi,
                    $b['kontrak']->sektor, $b['kontrak']->tanggal_kontrak->year, $b['kontrak']->mulai_cicil->format('d/m/Y'),
                    Fungsi::rp($b['posisi']['pinjaman_pokok']), Fungsi::rp($b['posisi']['pinjaman_jasa']), Fungsi::rp($b['posisi']['angsuran_pokok']), Fungsi::rp($b['posisi']['angsuran_jasa']),
                    Fungsi::rp($b['posisi']['saldo_pokok']), Fungsi::rp($b['posisi']['saldo_jasa']), Fungsi::rp($b['posisi']['saldo_jumlah']), Fungsi::rp($b['posisi']['tunggakan']),
                    $b['posisi']['telat'], $b['posisi']['kolektibilitas'], (string) $b['kontrak']->no_telp])->all(),
            ]]);
        }

        return view('kartu-piutang', [
            'kartu' => null,
            'daftar' => $daftar,
            'total' => collect(['pinjaman_pokok', 'angsuran_pokok', 'saldo_pokok', 'saldo_jasa', 'saldo_jumlah', 'tunggakan'])
                ->mapWithKeys(fn ($k) => [$k => $daftar->sum("posisi.{$k}")])->all(),
            'tanggal' => $tanggal,
            'filter' => $filter,
        ]);
    }

    /** Ekspor kartu piutang satu kontrak: ringkasan, riwayat transaksi, jadwal. */
    private function excelKartu(array $kartu, string $tanggal): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$k, $p] = [$kartu['kontrak'], $kartu['posisi']];
        $rp = fn (int $sen) => Fungsi::rp($sen);
        $judul = ['KARTU PIUTANG MITRA BINAAN', "{$k->no_kontrak} · {$k->nama_mitra} · {$k->kabupaten}, {$k->provinsi}", 'Posisi per '.Fungsi::tanggal($tanggal, 'd F Y')];

        return Fungsi::excel("Kartu Piutang {$k->no_kontrak} {$tanggal}", [
            ['nama' => 'Ringkasan', 'judul' => $judul, 'kolom' => ['Uraian', 'Pokok', 'Jasa', 'Jumlah'], 'baris' => [
                ['Pinjaman', $rp($p['pinjaman_pokok']), $rp($p['pinjaman_jasa']), $rp($p['pinjaman_jumlah'])],
                ['Angsuran', $rp($p['angsuran_pokok']), $rp($p['angsuran_jasa']), $rp($p['angsuran_jumlah'])],
                ['sel' => ['Saldo', $rp($p['saldo_pokok']), $rp($p['saldo_jasa']), $rp($p['saldo_jumlah'])], 'gaya' => 'total'],
                ['Tunggakan', null, null, $rp($p['tunggakan'])],
                ['Kolektibilitas', $p['kolektibilitas'], 'Telat (hari)', $p['telat']],
                ['Sektor', $k->sektor, 'Angsuran/bulan', $rp(Fungsi::sen($k->angsuran_bulanan))],
                ['Mulai cicil', $k->mulai_cicil->format('d/m/Y'), 'Lama (bulan)', $k->lama_bulan],
            ], 'lebar' => [22, 18, 18, 18]],
            ['nama' => 'Riwayat', 'judul' => $judul, 'kolom' => ['Tanggal', 'No bukti', 'Jenis', 'Pinjaman', 'Bayar pokok', 'Bayar jasa', 'Lebih bayar', 'Saldo pokok', 'Saldo jasa'],
                'baris' => $kartu['riwayat']->map(fn ($r) => [$r['jurnal']->tanggal->format('d/m/Y'), $r['jurnal']->no_bukti, $r['jurnal']->jenis,
                    $rp($r['tambah_pokok']), $rp($r['bayar_pokok']), $rp($r['bayar_jasa']), $rp($r['lebih']), $rp($r['saldo_pokok']), $rp($r['saldo_jasa'])])->all()],
            ['nama' => 'Jadwal', 'judul' => $judul, 'kolom' => ['Ke', 'Jatuh tempo', 'Pokok', 'Jasa', 'Jumlah', 'Terbayar', 'Status'],
                'baris' => array_map(fn ($a) => [$a['ke'], $a['jatuh_tempo']->format('d/m/Y'), $rp($a['pokok']), $rp($a['jasa']), $rp($a['pokok'] + $a['jasa']), $rp($a['terbayar']), $a['status']], $kartu['jadwal'])],
        ]);
    }
}
