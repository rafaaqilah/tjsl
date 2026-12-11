@props(['data', 'periode' => 'bulan'])
@php
    use App\Support\Fungsi as F;
    $n = fn ($v) => F::angka($v);
    $h = $data['hasil'];
    $sel = fn (callable $ambil) => collect([0, 1, 2])->map(fn ($i) => '<td class="angka">'.e($n($ambil($h[$i]))).'</td>')->join('');
@endphp
<table class="tabel tabel-laporan">
    <thead><x-laporan.judul-kolom :kolom="$data['kolom']" :periode="$periode" /></thead>
    <tbody>
        <tr class="baris-jumlah"><td>KAS DAN SETARA KAS PADA AWAL PERIODE</td>{!! $sel(fn ($x) => $x['kas_awal']) !!}</tr>
        <tr class="baris-jumlah"><td>KAS DAN SETARA KAS PADA AKHIR PERIODE</td>{!! $sel(fn ($x) => $x['kas_akhir']) !!}</tr>

        <tr class="baris-judul"><td colspan="4">I. AKTIVITAS OPERASI</td></tr>
        <tr class="baris-subjudul"><td colspan="4">KAS DITERIMA DARI</td></tr>
        @foreach ($data['susunan']['terima'] as $i => $label)
            <tr><td class="pl-8">{{ $i + 1 }}&nbsp;&nbsp;{{ $label }}</td>{!! $sel(fn ($x) => $x['nilai']['terima'][$label]) !!}</tr>
        @endforeach
        <tr class="baris-subjudul"><td colspan="4">KAS DIKELUARKAN UNTUK</td></tr>
        @foreach ($data['susunan']['keluar'] as $i => $label)
            <tr><td class="pl-8">{{ $i + 1 }}&nbsp;&nbsp;{{ $label }}</td>{!! $sel(fn ($x) => $x['nilai']['keluar'][$label]) !!}</tr>
        @endforeach
        <tr class="baris-jumlah"><td>KAS NETO DITERIMA (DIGUNAKAN) UNTUK AKTIVITAS OPERASI</td>{!! $sel(fn ($x) => $x['operasi']) !!}</tr>

        <tr class="baris-judul"><td colspan="4">II. AKTIVITAS INVESTASI</td></tr>
        <tr class="baris-subjudul"><td colspan="4">KAS DIKELUARKAN UNTUK</td></tr>
        <tr><td class="pl-8">1&nbsp;&nbsp;Pembelian Aktiva Tetap</td>{!! $sel(fn ($x) => $x['nilai']['investasi']['Pembelian Aktiva Tetap']) !!}</tr>
        <tr class="baris-jumlah"><td>KAS NETO DITERIMA (DIGUNAKAN) UNTUK AKTIVITAS INVESTASI</td>{!! $sel(fn ($x) => $x['investasi']) !!}</tr>

        @if (collect($h)->contains(fn ($x) => $x['pendanaan'] !== 0))
            <tr class="baris-judul"><td colspan="4">III. AKTIVITAS PENDANAAN</td></tr>
            <tr><td class="pl-8">1&nbsp;&nbsp;Penerimaan (pengembalian) dana program</td>{!! $sel(fn ($x) => $x['pendanaan']) !!}</tr>
        @endif
        <tr class="baris-total"><td>KENAIKAN (PENURUNAN) NETO DALAM KAS/SETARA KAS</td>{!! $sel(fn ($x) => $x['kenaikan']) !!}</tr>
    </tbody>
</table>
<p class="mt-2 text-xs {{ $data['cocok'] ? 'text-emerald-700' : 'text-inti-700' }} print:hidden">{{ $data['cocok'] ? 'Cek: kas awal + kenaikan = kas akhir (sesuai buku besar).' : 'Kas akhir tidak cocok dengan buku besar.' }}</p>
