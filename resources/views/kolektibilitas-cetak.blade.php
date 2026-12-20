@php
    use App\Support\Fungsi;
    $judul = [
        'pilihan' => 'Kolektibilitas Mitra Binaan (Sesuai Pilihan)',
        'lokasi' => 'Kolektibilitas Mitra Binaan per Lokasi',
        'kolektibilitas' => 'Rekap Kolektibilitas Mitra Binaan',
        'sektor' => 'Kolektibilitas Mitra Binaan per Sektor',
        'semua' => 'Kolektibilitas Semua Mitra Binaan',
    ][$jenis];
    $bobot = collect(config('tjsl.kolektibilitas'))->map(fn ($a) => $a['bobot']);
    $totalSaldo = $rekapKategori->sum('saldo');
    $tertimbang = $rekapKategori->map(fn ($r, $k) => intdiv($r['saldo'] * $bobot[$k], 100))->sum();
    $keteranganFilter = collect([
        ($filter['provinsi'] ?? null) ? 'Provinsi '.$filter['provinsi'] : null,
        ($filter['kabupaten'] ?? null) ? $filter['kabupaten'] : null,
        ($filter['sektor'] ?? null) ? 'Sektor '.$filter['sektor'] : null,
        ($filter['kolektibilitas'] ?? null) ? 'Kategori '.$filter['kolektibilitas'] : null,
        ($filter['cari'] ?? null) ? 'Cari "'.$filter['cari'].'"' : null,
    ])->filter()->join(' · ');
    $ttd = config('tjsl.penandatangan');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judul }} · SI TJSL</title>
    @vite(['resources/css/app.css'])
    <style>
        body { background: #fff; color: #0f172a; }
        .kc-halaman { max-width: 1120px; margin: 0 auto; padding: 24px; }
        .kc-tabel { width: 100%; border-collapse: collapse; font-size: 11.5px; }
        .kc-tabel th, .kc-tabel td { border: 1px solid #CBD5E1; padding: 5px 7px; vertical-align: top; }
        .kc-tabel thead th { background: #1B2A6B; color: #fff; font-weight: 600; text-align: left; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .kc-tabel tfoot td { background: #F1F5F9; font-weight: 700; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .kc-angka { text-align: right !important; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .kc-ttd { margin-top: 36px; display: flex; justify-content: flex-end; font-size: 12px; text-align: center; }
        .kc-ttd div { width: 240px; }
        @media print {
            @page { size: A4 landscape; margin: 12mm; }
            .kc-tidak-cetak { display: none !important; }
            .kc-halaman { padding: 0; max-width: none; }
            .kc-tabel { page-break-inside: auto; } .kc-tabel tr { page-break-inside: avoid; }
            thead { display: table-header-group; }
        }
    </style>
</head>
<body>
<div class="kc-halaman">
    <div class="kc-tidak-cetak mb-4 flex flex-wrap gap-2">
        <button type="button" onclick="window.print()" class="rounded-xl px-4 py-2 text-sm font-semibold text-white" style="background:#1B2A6B">Cetak</button>
        <button type="button" onclick="window.close()" class="rounded-xl px-4 py-2 text-sm font-semibold" style="box-shadow: inset 0 0 0 1px #CBD5E1">Tutup</button>
    </div>

    <x-laporan.kop :judul="$judul" :periode="'Per '.Fungsi::tanggal($tanggal, 'd F Y').($keteranganFilter && $jenis !== 'semua' ? ' · '.$keteranganFilter : '')" />

    <div class="mt-5">
        @if (in_array($jenis, ['pilihan', 'semua'], true))
            <table class="kc-tabel">
                <thead><tr><th>No</th><th>NK</th><th>Nama Mitra</th><th>Lokasi</th><th>Sektor</th><th class="kc-angka">Angsuran/bln</th><th class="kc-angka">Saldo pokok</th><th class="kc-angka">Tunggakan</th><th class="kc-angka">Telat (hari)</th><th>Kolektibilitas</th></tr></thead>
                <tbody>
                    @forelse ($daftar as $i => $b)
                        @php [$k, $p] = [$b['kontrak'], $b['posisi']]; @endphp
                        <tr>
                            <td>{{ $i + 1 }}</td><td>{{ $k->no_kontrak }}</td><td>{{ $k->nama_mitra }}</td>
                            <td>{{ $k->kabupaten }}, {{ $k->provinsi }}</td><td>{{ $k->sektor }}</td>
                            <td class="kc-angka">{{ Fungsi::angka($k->angsuran_bulanan) }}</td>
                            <td class="kc-angka">{{ Fungsi::angka($p['saldo_pokok']) }}</td>
                            <td class="kc-angka">{{ $p['tunggakan'] ? Fungsi::angka($p['tunggakan']) : '–' }}</td>
                            <td class="kc-angka">{{ $p['telat'] }}</td>
                            <td>{{ $p['kolektibilitas'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" style="text-align:center">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
                @if ($daftar->isNotEmpty())
                    <tfoot><tr><td colspan="6">Jumlah ({{ $daftar->count() }} mitra)</td>
                        <td class="kc-angka">{{ Fungsi::angka($daftar->sum('posisi.saldo_pokok')) }}</td>
                        <td class="kc-angka">{{ Fungsi::angka($daftar->sum('posisi.tunggakan')) }}</td><td colspan="2"></td></tr></tfoot>
                @endif
            </table>
        @elseif ($jenis === 'lokasi')
            <table class="kc-tabel">
                <thead><tr><th>Provinsi</th><th>Kabupaten/kota</th><th class="kc-angka">Mitra</th>@foreach ($kategori as $k)<th class="kc-angka">{{ $k }}</th>@endforeach<th class="kc-angka">Jumlah saldo</th></tr></thead>
                <tbody>
                    @forelse ($rekapWilayah as $r)
                        <tr><td>{{ $r['provinsi'] }}</td><td>{{ $r['kabupaten'] }}</td><td class="kc-angka">{{ $r['jumlah'] }}</td>
                            @foreach ($kategori as $k)<td class="kc-angka">{{ $r[$k] ? Fungsi::angka($r[$k]) : '–' }}</td>@endforeach
                            <td class="kc-angka">{{ Fungsi::angka($r['saldo']) }}</td></tr>
                    @empty
                        <tr><td colspan="{{ 4 + count($kategori) }}" style="text-align:center">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
                @if ($rekapWilayah->isNotEmpty())
                    <tfoot><tr><td colspan="2">Jumlah</td><td class="kc-angka">{{ $rekapWilayah->sum('jumlah') }}</td>
                        @foreach ($kategori as $k)<td class="kc-angka">{{ Fungsi::angka($rekapWilayah->sum($k)) }}</td>@endforeach
                        <td class="kc-angka">{{ Fungsi::angka($rekapWilayah->sum('saldo')) }}</td></tr></tfoot>
                @endif
            </table>
        @elseif ($jenis === 'sektor')
            <table class="kc-tabel">
                <thead><tr><th>Sektor usaha</th><th class="kc-angka">Mitra</th>@foreach ($kategori as $k)<th class="kc-angka">{{ $k }}</th>@endforeach<th class="kc-angka">Jumlah saldo</th></tr></thead>
                <tbody>
                    @forelse ($rekapSektor as $r)
                        <tr><td>{{ $r['sektor'] }}</td><td class="kc-angka">{{ $r['jumlah'] }}</td>
                            @foreach ($kategori as $k)<td class="kc-angka">{{ $r[$k] ? Fungsi::angka($r[$k]).' ('.$r['n_'.$k].')' : '–' }}</td>@endforeach
                            <td class="kc-angka">{{ Fungsi::angka($r['saldo']) }}</td></tr>
                    @empty
                        <tr><td colspan="{{ 3 + count($kategori) }}" style="text-align:center">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
                @if ($rekapSektor->isNotEmpty())
                    <tfoot><tr><td>Jumlah</td><td class="kc-angka">{{ $rekapSektor->sum('jumlah') }}</td>
                        @foreach ($kategori as $k)<td class="kc-angka">{{ Fungsi::angka($rekapSektor->sum($k)) }}</td>@endforeach
                        <td class="kc-angka">{{ Fungsi::angka($rekapSektor->sum('saldo')) }}</td></tr></tfoot>
                @endif
            </table>
            <p class="mt-2 text-xs text-slate-500">Angka dalam kurung = jumlah mitra.</p>
        @else
            <table class="kc-tabel" style="max-width: 760px">
                <thead><tr><th>Kategori</th><th class="kc-angka">Jumlah mitra</th><th class="kc-angka">Saldo pokok</th><th class="kc-angka">Bobot</th><th class="kc-angka">Saldo tertimbang</th></tr></thead>
                <tbody>
                    @foreach ($rekapKategori as $k => $r)
                        <tr><td>{{ $k }}</td><td class="kc-angka">{{ $r['jumlah'] }}</td><td class="kc-angka">{{ Fungsi::angka($r['saldo']) }}</td>
                            <td class="kc-angka">{{ $bobot[$k] }}%</td><td class="kc-angka">{{ Fungsi::angka(intdiv($r['saldo'] * $bobot[$k], 100)) }}</td></tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr><td>Jumlah</td><td class="kc-angka">{{ $rekapKategori->sum('jumlah') }}</td><td class="kc-angka">{{ Fungsi::angka($totalSaldo) }}</td><td></td><td class="kc-angka">{{ Fungsi::angka($tertimbang) }}</td></tr>
                    <tr><td colspan="4">Tingkat pengembalian (tertimbang)</td><td class="kc-angka">{{ $totalSaldo > 0 ? number_format($tertimbang / $totalSaldo * 100, 2, ',', '.') : '0,00' }}%</td></tr>
                </tfoot>
            </table>
        @endif
    </div>

    <div class="kc-ttd">
        <div>
            <p>Bandung, {{ Fungsi::tanggal(now(), 'd F Y') }}</p>
            <p>{{ $ttd['jabatan'] ?? 'Manager TJSL' }}</p>
            <div style="height: 64px"></div>
            <p class="font-semibold" style="text-decoration: underline">{{ $ttd['nama'] ?? '' }}</p>
            <p>{{ $ttd['nip'] ?? '' }}</p>
        </div>
    </div>
    <p class="mt-6 text-xs text-slate-400">Dicetak dari SI TJSL oleh {{ auth()->user()->nama }} · {{ now()->format('d/m/Y H:i') }}</p>
</div>
<script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
</body>
</html>
