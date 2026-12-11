<?php

namespace App\Http\Controllers;

use App\Support\Fungsi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu Kolektibilitas: kategori kolektibilitas setiap Mitra Binaan per tanggal,
 * dihitung langsung dari jurnal, dengan rekap per provinsi dan kabupaten/kota.
 */
class KolektibilitasController extends Controller
{
    public function index(Request $request): View|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        $filter = $request->validate([
            'tanggal' => ['nullable', 'date'],
            'provinsi' => ['nullable', Rule::in(array_keys(config('tjsl.wilayah')))],
            'kabupaten' => ['nullable', 'string', 'max:60'],
            'sektor' => ['nullable', Rule::in(config('tjsl.sektor'))],
            'kolektibilitas' => ['nullable', Rule::in(array_keys(config('tjsl.kolektibilitas')))],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);
        $tanggal = $filter['tanggal'] ?? now()->toDateString();

        $semua = Fungsi::daftarPosisi($tanggal, array_merge($filter, ['kolektibilitas' => null]))
            ->filter(fn ($b) => $b['posisi']['disalurkan'] && ! $b['posisi']['lunas']);
        $daftar = ($filter['kolektibilitas'] ?? null)
            ? $semua->filter(fn ($b) => $b['posisi']['kolektibilitas'] === $filter['kolektibilitas'])
            : $semua;

        $kategori = array_keys(config('tjsl.kolektibilitas'));
        $rekapWilayah = $semua->groupBy(fn ($b) => $b['kontrak']->provinsi.'|'.$b['kontrak']->kabupaten)->sortKeys()
            ->map(function ($g, $kunci) use ($kategori) {
                [$provinsi, $kabupaten] = explode('|', $kunci);
                $baris = ['provinsi' => $provinsi, 'kabupaten' => $kabupaten, 'jumlah' => $g->count(), 'saldo' => $g->sum('posisi.saldo_pokok')];
                foreach ($kategori as $k) {
                    $baris[$k] = $g->where('posisi.kolektibilitas', $k)->sum('posisi.saldo_pokok');
                }

                return $baris;
            })->values();

        if ($request->query('unduh') === 'excel') {
            return Fungsi::excel('Kolektibilitas '.$tanggal, [
                ['nama' => 'Per Mitra', 'judul' => ['KOLEKTIBILITAS MITRA BINAAN', 'Per '.Fungsi::tanggal($tanggal, 'd F Y')],
                    'kolom' => ['NK', 'Nama', 'Kabupaten/kota', 'Provinsi', 'Sektor', 'Angsuran/bln', 'Saldo pokok', 'Tunggakan', 'Bulan tunggak', 'Telat (hari)', 'Kategori', 'Telepon'],
                    'baris' => $daftar->sortByDesc(fn ($b) => $b['posisi']['telat'])->map(fn ($b) => [$b['kontrak']->no_kontrak, $b['kontrak']->nama_mitra, $b['kontrak']->kabupaten,
                        $b['kontrak']->provinsi, $b['kontrak']->sektor, Fungsi::rp(Fungsi::sen($b['kontrak']->angsuran_bulanan)), Fungsi::rp($b['posisi']['saldo_pokok']),
                        Fungsi::rp($b['posisi']['tunggakan']), $b['posisi']['bulan_tunggak'], $b['posisi']['telat'], $b['posisi']['kolektibilitas'], (string) $b['kontrak']->no_telp])->values()->all()],
                ['nama' => 'Per Wilayah', 'judul' => ['REKAP KOLEKTIBILITAS PER WILAYAH', 'Per '.Fungsi::tanggal($tanggal, 'd F Y')],
                    'kolom' => array_merge(['Provinsi', 'Kabupaten/kota', 'Mitra'], $kategori, ['Jumlah']),
                    'baris' => $rekapWilayah->map(fn ($r) => array_merge([$r['provinsi'], $r['kabupaten'], $r['jumlah']], array_map(fn ($k) => Fungsi::rp($r[$k]), $kategori), [Fungsi::rp($r['saldo'])]))->all()],
            ]);
        }

        return view('kolektibilitas', [
            'daftar' => $daftar->sortByDesc(fn ($b) => $b['posisi']['telat'])->values(),
            'rekapWilayah' => $rekapWilayah,
            'rekapKategori' => collect($kategori)->mapWithKeys(fn ($k) => [$k => [
                'jumlah' => $semua->where('posisi.kolektibilitas', $k)->count(),
                'saldo' => $semua->where('posisi.kolektibilitas', $k)->sum('posisi.saldo_pokok'),
            ]]),
            'kategori' => $kategori,
            'tanggal' => $tanggal,
            'filter' => $filter,
        ]);
    }
}
