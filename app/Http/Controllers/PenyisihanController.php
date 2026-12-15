<?php

namespace App\Http\Controllers;

use App\Models\Penyisihan;
use App\Support\Fungsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menu Penyisihan Piutang: kertas kerja aging (diunduh ke Excel untuk dihitung dengan tarif),
 * lalu hasil penyisihan per sektor diinput dan selisihnya dijurnal otomatis.
 */
class PenyisihanController extends Controller
{
    public function index(Request $request): View
    {
        $tanggal = $request->validate(['tanggal' => ['nullable', 'date']])['tanggal'] ?? now()->toDateString();
        $aging = $this->aging($tanggal);

        return view('penyisihan', [
            'tanggal' => $tanggal,
            'aging' => $aging,
            'saldoAkun' => Fungsi::saldoSemuaAkun($tanggal)[config('tjsl.akun.penyisihan_piutang')] ?? 0,
            'perSektor' => Fungsi::penyisihanPerSektor($tanggal),
            'riwayat' => Penyisihan::query()->with('jurnal')->orderByDesc('tanggal')->get()->groupBy(fn ($p) => $p->tanggal->toDateString()),
            'halaman' => 'daftar',
        ]);
    }

    public function tambah(Request $request): View
    {
        return $this->index($request)->with('halaman', 'form');
    }

    /** Kertas kerja aging dalam Excel: tarif per kategori diisi, penyisihan per sektor dihitung rumus. */
    public function kertasKerja(Request $request): StreamedResponse
    {
        $tanggal = $request->validate(['tanggal' => ['nullable', 'date']])['tanggal'] ?? now()->toDateString();
        $aging = $this->aging($tanggal);
        $kategori = array_keys(config('tjsl.kolektibilitas'));
        $saatIni = Fungsi::penyisihanPerSektor($tanggal);

        $barisRekap = [['sel' => array_merge(['Tarif penyisihan (%) — ISI'], array_fill(0, count($kategori), null), [null, null, null, null]), 'gaya' => 'isian']];
        $awal = 6;
        foreach ($aging['sektor'] as $i => $sektor) {
            $r = $awal + $i;
            $barisRekap[] = array_merge([$sektor], array_map(fn ($k) => Fungsi::rp($aging['matriks'][$sektor][$k] ?? 0), $kategori), [
                "=SUM(B{$r}:E{$r})",
                "=ROUND(SUMPRODUCT(B{$r}:E{$r},\$B\$5:\$E\$5)/100,0)",
                Fungsi::rp($saatIni[$sektor] ?? 0),
                "=G{$r}-H{$r}",
            ]);
        }
        $akhir = $awal + count($aging['sektor']) - 1;
        $barisRekap[] = ['sel' => array_merge(['Jumlah'], array_map(fn ($kol) => "=SUM({$kol}{$awal}:{$kol}{$akhir})", ['B', 'C', 'D', 'E', 'F', 'G', 'H', 'I'])), 'gaya' => 'total'];

        $rincian = [];
        foreach ($aging['daftar'] as $b) {
            [$k, $p] = [$b['kontrak'], $b['posisi']];
            $rincian[] = [$k->no_kontrak, $k->nama_mitra, $k->sektor, $k->kabupaten, $k->provinsi, $k->tanggal_kontrak->year,
                Fungsi::rp($p['saldo_pokok']), Fungsi::rp($p['tunggakan']), $p['telat'], $p['kolektibilitas']];
        }

        return Fungsi::excel('Kertas Kerja Aging Penyisihan '.$tanggal, [
            [
                'nama' => 'Kertas Kerja',
                'judul' => ['KERTAS KERJA PENYISIHAN PIUTANG MITRA BINAAN', 'Posisi '.Fungsi::tanggal($tanggal, 'd F Y').' · Unit TJSL PT INTI (Persero)'],
                'kolom' => array_merge(['Sektor'], $kategori, ['Jumlah saldo pokok', 'Penyisihan seharusnya', 'Saldo penyisihan saat ini', 'Selisih (dijurnal)']),
                'baris' => $barisRekap,
                'lebar' => [22, 16, 16, 16, 16, 18, 20, 20, 18],
            ],
            [
                'nama' => 'Rincian Mitra',
                'judul' => ['RINCIAN UMUR PIUTANG PER MITRA BINAAN', 'Posisi '.Fungsi::tanggal($tanggal, 'd F Y')],
                'kolom' => ['NK', 'Nama', 'Sektor', 'Lokasi', 'Provinsi', 'Thn', 'Saldo pokok', 'Tunggakan', 'Telat (hari)', 'Kolektibilitas'],
                'baris' => $rincian,
            ],
            [
                'nama' => 'Petunjuk',
                'judul' => ['PETUNJUK'],
                'baris' => [
                    ['1. Isi tarif penyisihan (%) per kategori kolektibilitas pada baris berwarna kuning (B5:E5).'],
                    ['2. Kolom "Penyisihan seharusnya" dihitung otomatis per sektor.'],
                    ['3. Masukkan angka "Penyisihan seharusnya" per sektor ke menu Penyisihan Piutang > Input hasil penyisihan.'],
                    ['4. SI TJSL menjurnal selisihnya otomatis: Beban Penyisihan Piutang / Alokasi Penyisihan Piutang.'],
                ],
            ],
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $sektorList = config('tjsl.sektor');
        $data = $request->validate([
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'nilai' => ['required', 'array'],
            'nilai.*' => ['nullable', 'string', 'max:30'],
        ]);

        $nilaiSektor = [];
        foreach ($sektorList as $sektor) {
            $sen = Fungsi::sen($data['nilai'][$sektor] ?? 0);
            if ($sen < 0) {
                return back()->withInput()->withErrors(["nilai.{$sektor}" => "Penyisihan sektor {$sektor} tidak boleh negatif."]);
            }
            if ($sen > 0) {
                $nilaiSektor[$sektor] = $sen;
            }
        }

        $jurnal = Fungsi::simpanPenyisihan($data['tanggal'], $nilaiSektor, $request->user());

        return redirect()->route('penyisihan', ['tanggal' => $data['tanggal']])->with('sukses', $jurnal
            ? 'Hasil penyisihan tersimpan dan selisihnya dijurnal ('.$jurnal->no_bukti.').'
            : 'Hasil penyisihan tersimpan. Saldo penyisihan sudah sama, tidak ada jurnal penyesuaian.');
    }

    /** Saldo pokok piutang berjalan per sektor dan kategori kolektibilitas. */
    private function aging(string $tanggal): array
    {
        $daftar = Fungsi::daftarPosisi($tanggal)->filter(fn ($b) => $b['posisi']['disalurkan'] && ! $b['posisi']['lunas'])->values();
        $matriks = [];
        foreach ($daftar as $b) {
            $matriks[$b['kontrak']->sektor][$b['posisi']['kolektibilitas']] = ($matriks[$b['kontrak']->sektor][$b['posisi']['kolektibilitas']] ?? 0) + $b['posisi']['saldo_pokok'];
        }
        $sektor = array_values(array_filter(config('tjsl.sektor'), fn ($s) => isset($matriks[$s])));

        return ['daftar' => $daftar, 'matriks' => $matriks, 'sektor' => $sektor];
    }
}
