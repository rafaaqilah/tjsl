@props(['data'])
@php use App\Support\Fungsi as F; $n = fn ($v) => F::angka($v); $p = fn ($v) => number_format($v, 2, ',', '.'); @endphp
<p class="font-semibold text-navy-800">1. Tingkat Pengembalian Pinjaman Mitra Binaan</p>
<table class="tabel tabel-laporan mt-2">
    <thead><tr><th>No</th><th>Kolektibilitas</th><th class="angka">Saldo</th><th class="angka">Bobot</th><th class="angka">Timbang</th></tr></thead>
    <tbody>
        @foreach ($data['kolektibilitas'] as $i => $b)
            <tr><td>{{ $i + 1 }}</td><td>{{ $b['nama'] }}</td><td class="angka">{{ $n($b['saldo']) }}</td><td class="angka">{{ $b['bobot'] }}%</td><td class="angka">{{ $n($b['timbang']) }}</td></tr>
        @endforeach
        <tr class="baris-total"><td></td><td>Total</td><td class="angka">{{ $n($data['total_saldo']) }}</td><td></td><td class="angka">{{ $n($data['total_timbang']) }}</td></tr>
    </tbody>
</table>
<p class="mt-3 text-sm">Kolektibilitas = {{ $n($data['total_timbang']) }} ÷ {{ $n($data['total_saldo']) }} = <strong>{{ $p($data['persen_kolektibilitas']) }}%</strong> · <strong>SKOR {{ $data['skor_kolektibilitas'] }}</strong></p>

<p class="mt-6 font-semibold text-navy-800">2. Efektivitas Penyaluran Dana</p>
<div class="mt-2 grid gap-6 lg:grid-cols-2">
    <table class="tabel tabel-laporan">
        <thead><tr><th colspan="2">Dana Tersedia</th></tr></thead>
        <tbody>
            @foreach ($data['tersedia'] as $i => [$label, $nilai])<tr><td>{{ $i + 1 }}&nbsp;&nbsp;{{ $label }}</td><td class="angka">{{ $n($nilai) }}</td></tr>@endforeach
            <tr class="baris-total"><td>Jumlah Dana Tersedia</td><td class="angka">{{ $n($data['jumlah_tersedia']) }}</td></tr>
        </tbody>
    </table>
    <table class="tabel tabel-laporan">
        <thead><tr><th colspan="2">Dana Yang Disalurkan</th></tr></thead>
        <tbody>
            @foreach ($data['disalurkan'] as $i => [$label, $nilai])<tr><td>{{ $i + 1 }}&nbsp;&nbsp;{{ $label }}</td><td class="angka">{{ $n($nilai) }}</td></tr>@endforeach
            <tr class="baris-total"><td>Jumlah Dana Yang Disalurkan</td><td class="angka">{{ $n($data['jumlah_disalurkan']) }}</td></tr>
        </tbody>
    </table>
</div>
<p class="mt-3 text-sm">Efektivitas = Jumlah Dana Yang Disalurkan ÷ Jumlah Dana Tersedia = {{ $n($data['jumlah_disalurkan']) }} ÷ {{ $n($data['jumlah_tersedia']) }} = <strong>{{ $p($data['persen_efektivitas']) }}%</strong> · <strong>SKOR {{ $data['skor_efektivitas'] }}</strong></p>
<p class="mt-1 text-xs text-slate-500">Tabel skor di config/tjsl.php (skor_kolektibilitas, skor_efektivitas) · [ISI: konfirmasi tabel skor resmi]</p>
