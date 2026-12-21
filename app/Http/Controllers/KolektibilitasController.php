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
            'tampilan' => ['nullable', Rule::in(['mitra', 'wilayah'])],
            'cetak' => ['nullable', 'string', 'max:20'],
        ]);
        $tanggal = $filter['tanggal'] ?? now()->toDateString();

        $semua = Fungsi::daftarPosisi($tanggal, array_merge($filter, ['kolektibilitas' => null]))
            ->filter(fn ($b) => $b['posisi']['disalurkan'] && ! $b['posisi']['lunas']);
        $daftar = ($filter['kolektibilitas'] ?? null)
            ? $semua->filter(fn ($b) => $b['posisi']['kolektibilitas'] === $filter['kolektibilitas'])
            : $semua;
        // Tampilan: daftar per mitra (bawaan) atau rekap per wilayah
        $filter['tampilan'] ??= 'mitra';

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

        // Rekap per sektor usaha (untuk cetak per sektor)
        $rekapSektor = $semua->groupBy(fn ($b) => $b['kontrak']->sektor ?: 'Lain-lain')->sortKeys()
            ->map(function ($g, $sektor) use ($kategori) {
                $baris = ['sektor' => $sektor, 'jumlah' => $g->count(), 'saldo' => $g->sum('posisi.saldo_pokok')];
                foreach ($kategori as $k) {
                    $baris[$k] = $g->where('posisi.kolektibilitas', $k)->sum('posisi.saldo_pokok');
                    $baris['n_'.$k] = $g->where('posisi.kolektibilitas', $k)->count();
                }

                return $baris;
            })->values();
        $rekapKategori = collect($kategori)->mapWithKeys(fn ($k) => [$k => [
            'jumlah' => $semua->where('posisi.kolektibilitas', $k)->count(),
            'saldo' => $semua->where('posisi.kolektibilitas', $k)->sum('posisi.saldo_pokok'),
        ]]);

        // Cetak: pilihan (sesuai filter), lokasi, kolektibilitas, sektor, semua mitra binaan
        if ($jenisCetak = $request->query('cetak')) {
            abort_unless(in_array($jenisCetak, ['pilihan', 'lokasi', 'kolektibilitas', 'sektor', 'semua'], true), 404);
            $semuaMitra = $jenisCetak === 'semua'
                ? Fungsi::daftarPosisi($tanggal, ['kolektibilitas' => null])->filter(fn ($b) => $b['posisi']['disalurkan'] && ! $b['posisi']['lunas'])
                    ->sortBy(fn ($b) => [$b['kontrak']->provinsi, $b['kontrak']->kabupaten, $b['kontrak']->no_kontrak])->values()
                : null;

            return view('kolektibilitas-cetak', [
                'jenis' => $jenisCetak,
                'daftar' => $jenisCetak === 'semua' ? $semuaMitra : $daftar->sortByDesc(fn ($b) => $b['posisi']['telat'])->values(),
                'rekapWilayah' => $rekapWilayah,
                'rekapSektor' => $rekapSektor,
                'rekapKategori' => $rekapKategori,
                'kategori' => $kategori,
                'tanggal' => $tanggal,
                'filter' => $filter,
            ]);
        }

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
            'rekapKategori' => $rekapKategori,
            'kategori' => $kategori,
            'tanggal' => $tanggal,
            'filter' => $filter,
        ]);
    }

    /**
     * Overview kolektibilitas satu Mitra Binaan: posisi per tanggal, perilaku pembayaran
     * per angsuran (kapan dilunasi, tepat waktu atau terlambat), dan riwayat pembayaran cicilan.
     */
    public function lihat(Request $request, \App\Models\Kontrak $kontrak): View
    {
        $tanggal = $request->validate(['tanggal' => ['nullable', 'date']])['tanggal'] ?? now()->toDateString();
        $kartu = Fungsi::kartuPiutang($kontrak, $tanggal);

        // Riwayat pembayaran (jurnal yang mengurangi pokok/jasa), dengan jumlah kumulatif
        // Cicilan yang sudah dikoreksi dan jurnal pembaliknya saling meniadakan (tanggal sama), jadi keduanya tidak ditampilkan
        $dibalik = $kartu['riwayat']->filter(fn ($r) => $r['jurnal']->bayar === 'Pembalik')->map(fn ($r) => $r['jurnal']->id_koreksi)->all();
        $pembayaran = $kartu['riwayat']
            ->reject(fn ($r) => $r['jurnal']->bayar === 'Pembalik' || in_array($r['jurnal']->id, $dibalik, true))
            ->filter(fn ($r) => $r['bayar_pokok'] + $r['bayar_jasa'] + $r['lebih'] > 0)->values();
        $hariIni = \Illuminate\Support\Carbon::parse($tanggal);

        // Pembayaran yang tidak punya tanggal di sistem (jasa dibayar di muka / saldo awal data lama)
        $tercatat = $pembayaran->sum(fn ($r) => $r['bayar_pokok'] + $r['bayar_jasa']);
        $awal = max(0, $kartu['posisi']['angsuran_jumlah'] - $tercatat);
        $titik = $awal > 0 ? [[null, $awal]] : [];
        $kumulatif = $awal;
        foreach ($pembayaran as $r) {
            $kumulatif += $r['bayar_pokok'] + $r['bayar_jasa'];
            $titik[] = [\Illuminate\Support\Carbon::parse($r['jurnal']->tanggal), $kumulatif];
        }

        // Kapan setiap angsuran tertutup penuh oleh pembayaran kumulatif
        $tagihanKumulatif = 0;
        $perilaku = ['tepat' => 0, 'telat' => 0, 'awal' => 0, 'tertunggak' => 0, 'jatuh_tempo' => 0];
        $jadwal = collect($kartu['jadwal'])->map(function ($a) use (&$tagihanKumulatif, $titik, $hariIni, &$perilaku) {
            $tagihanKumulatif += $a['pokok'] + $a['jasa'];
            $lunas = false;
            $dilunasi = null;
            foreach ($titik as [$tgl, $jml]) {
                if ($jml >= $tagihanKumulatif) {
                    $lunas = true;
                    $dilunasi = $tgl;
                    break;
                }
            }
            $lewat = $a['jatuh_tempo']->lt($hariIni);
            if ($a['jatuh_tempo']->lte($hariIni)) {
                $perilaku['jatuh_tempo']++;
            }
            $telat = $dilunasi ? max(0, (int) $a['jatuh_tempo']->diffInDays($dilunasi, false)) : null;
            if ($lunas && ! $dilunasi) {
                $perilaku['awal']++;
            } elseif ($lunas) {
                $perilaku[$telat > 0 ? 'telat' : 'tepat']++;
            } elseif ($lewat) {
                $perilaku['tertunggak']++;
            }

            return $a + ['lunas_awal' => $lunas && ! $dilunasi, 'dilunasi' => $dilunasi, 'telat_hari' => $telat,
                'telat_berjalan' => ! $lunas && $lewat ? (int) $a['jatuh_tempo']->diffInDays($hariIni) : null];
        });

        return view('kolektibilitas-lihat', $kartu + [
            'tanggal' => $tanggal,
            'jadwalBayar' => $jadwal,
            'pembayaran' => $pembayaran,
            'perilaku' => $perilaku,
            'bermasalah' => Fungsi::tanggalBermasalah($kartu['posisi'], $tanggal),
        ]);
    }
}
