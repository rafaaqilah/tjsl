@php
    use App\Support\Fungsi;
    use App\Http\Controllers\TagihanController;
    $ket = TagihanController::keteranganFilter($filter);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Data Tunggakan {{ $tanggal }}</title>
    <style>
        @page { margin: 12mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 7.5pt; color: #0f172a; }
        h1 { font-size: 11pt; margin: 0; color: #172B66; text-align: center; }
        .sub { text-align: center; color: #475569; margin: 2px 0 8px; }
        .ringkas { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .ringkas td { border: 1px solid #cbd5e1; padding: 4px 6px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #1B2A6B; color: #fff; text-align: left; padding: 4px; font-weight: bold; }
        table.data td { border-bottom: 1px solid #e2e8f0; padding: 3px 4px; vertical-align: top; }
        .angka { text-align: right; white-space: nowrap; }
        tfoot td { font-weight: bold; background: #f1f5f9; border-top: 1.5px solid #94a3b8; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <h1>DATA TUNGGAKAN MITRA BINAAN</h1>
    <div class="sub">Unit TJSL PT INTI (Persero) · per {{ Fungsi::tanggal($tanggal, 'd F Y') }}@if ($ket) · {{ $ket }}@endif</div>

    <table class="ringkas">
        <tr>
            <td><strong>{{ $ringkasan['jumlah'] }}</strong> mitra menunggak</td>
            <td>Total tunggakan <strong>{{ Fungsi::rupiah($ringkasan['total']) }}</strong></td>
            @foreach ($ringkasan['kategori'] as $k => $r)<td>{{ $k }}: <strong>{{ $r['jumlah'] }}</strong></td>@endforeach
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr><th>No</th><th>No Kontrak</th><th>Nama</th><th>Lokasi</th><th class="angka">Kewajiban</th><th class="angka">Jumlah Cicilan</th>
                <th class="angka">Tunggakan</th><th>Tahun</th><th class="angka">Umur</th><th>Kolektibilitas</th><th>Penagihan terakhir</th><th>Saran tindakan</th></tr>
        </thead>
        <tbody>
            @forelse ($baris as $i => $r)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $r['no_kontrak'] }}</td>
                    <td>{{ $r['nama'] }}</td>
                    <td>{{ $r['kabupaten'] }}</td>
                    <td class="angka">{{ Fungsi::rupiah($r['kewajiban']) }}</td>
                    <td class="angka">{{ Fungsi::rupiah($r['cicilan']) }}</td>
                    <td class="angka"><strong>{{ Fungsi::rupiah($r['tunggakan']) }}</strong></td>
                    <td>{{ $r['tahun'] ?? '–' }}</td>
                    <td class="angka">{{ $r['umur_bulan'] }} bln ({{ $r['telat'] }} hr)</td>
                    <td>{{ $r['kolektibilitas'] }}</td>
                    <td>{{ $r['terakhir'] ? Fungsi::tanggal($r['terakhir']->tanggal).' · '.$r['terakhir']->cara : '–' }}</td>
                    <td>{{ $r['saran'] }}</td>
                </tr>
            @empty
                <tr><td colspan="12" style="text-align: center; padding: 12px">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
        @if ($baris->isNotEmpty())
            <tfoot><tr><td colspan="4">Jumlah ({{ $baris->count() }} mitra)</td>
                <td class="angka">{{ Fungsi::rupiah($baris->sum('kewajiban')) }}</td><td class="angka">{{ Fungsi::rupiah($baris->sum('cicilan')) }}</td>
                <td class="angka">{{ Fungsi::rupiah($baris->sum('tunggakan')) }}</td><td colspan="5"></td></tr></tfoot>
        @endif
    </table>
    <div style="margin-top: 8px; color: #64748b">Umur tunggakan dihitung dari jatuh tempo angsuran tertua yang belum lunas (1 bulan = 30 hari). Dicetak oleh {{ auth()->user()->nama }} · {{ now()->format('d/m/Y H:i') }}</div>
</body>
</html>
