@props(['data', 'periode' => 'bulan'])
@php
    use App\Support\Fungsi as F;
    $n = fn ($v) => F::angka($v);
    $baris3 = fn ($nilai) => collect($nilai)->map(fn ($v) => '<td class="angka">'.e($n($v)).'</td>')->join('');
    $nol = [0, 0, 0];
@endphp
<table class="tabel tabel-laporan">
    <thead><x-laporan.judul-kolom :kolom="$data['kolom']" :periode="$periode" /></thead>
    <tbody>
        <tr class="baris-jumlah"><td>ASET NETO AWAL TAHUN</td>{!! $baris3($data['aset_neto_awal']) !!}</tr>
        <tr class="baris-jumlah"><td>ASET NETO AKHIR TAHUN</td>{!! $baris3($data['aset_neto_akhir']) !!}</tr>
        <tr class="baris-total"><td>KENAIKAN/(PENURUNAN) ASET NETO</td>{!! $baris3($data['kenaikan']) !!}</tr>

        <tr class="baris-judul"><td colspan="4">PERUBAHAN ASET NETO TIDAK TERIKAT</td></tr>
        <tr class="baris-subjudul"><td colspan="4">PENDAPATAN</td></tr>
        @foreach ($data['pendapatan'] as $i => $b)
            <tr><td class="pl-8">{{ $i + 1 }}&nbsp;&nbsp;{{ $b['nama'] }}</td>{!! $baris3($b['nilai']) !!}</tr>
        @endforeach
        <tr class="baris-jumlah"><td>JUMLAH 1</td>{!! $baris3($data['jumlah_pendapatan']) !!}</tr>
        <tr class="baris-subjudul"><td colspan="4">ALOKASI BUMN PEDULI DAN ASET NETO YANG BERAKHIR</td></tr>
        @foreach (['Alokasi Dana BUMN Peduli', 'ANTT Berakhir Pemenuhan Program', 'ANTT Berakhir Waktu'] as $i => $nama)
            <tr><td class="pl-8">{{ $i + 1 }}&nbsp;&nbsp;{{ $nama }}</td>{!! $baris3($nol) !!}</tr>
        @endforeach
        <tr class="baris-jumlah"><td>JUMLAH 2</td>{!! $baris3($nol) !!}</tr>
        <tr class="baris-jumlah"><td>JUMLAH PENDAPATAN</td>{!! $baris3($data['jumlah_pendapatan']) !!}</tr>
        @if (array_filter($data['dana_langsung']))
            <tr><td class="pl-8">Penambahan/(pengurangan) dana program langsung</td>{!! $baris3($data['dana_langsung']) !!}</tr>
        @endif

        <tr class="baris-subjudul"><td colspan="4">BEBAN</td></tr>
        @foreach ($data['beban'] as $i => $b)
            <tr><td class="pl-8">{{ $i + 1 }}&nbsp;&nbsp;{{ $b['nama'] }}</td>{!! $baris3($b['nilai']) !!}</tr>
        @endforeach
        <tr class="baris-jumlah"><td>JUMLAH BEBAN</td>{!! $baris3($data['jumlah_beban']) !!}</tr>
        <tr class="baris-total"><td>KENAIKAN/(PENURUNAN) ASET NETO TIDAK TERIKAT</td>{!! $baris3($data['kenaikan_tidak_terikat']) !!}</tr>

        <tr class="baris-judul"><td colspan="4">PERUBAHAN ASET NETO TERIKAT TEMPORER</td></tr>
        <tr><td class="pl-8">1&nbsp;&nbsp;ANTT Terbebaskan</td>{!! $baris3($nol) !!}</tr>
        <tr><td class="pl-8">2&nbsp;&nbsp;ANTT Penyisihan BUMN Peduli</td>{!! $baris3($nol) !!}</tr>
        <tr class="baris-jumlah"><td>KENAIKAN/(PENURUNAN) ASET NETO TERIKAT TEMPORER</td>{!! $baris3($nol) !!}</tr>
        <tr class="baris-judul"><td colspan="4">PERUBAHAN ASET NETO TERIKAT PERMANEN</td></tr>
        <tr><td class="pl-8">1&nbsp;&nbsp;Sumbangan Terikat</td>{!! $baris3($nol) !!}</tr>
        <tr class="baris-jumlah"><td>KENAIKAN/(PENURUNAN) ASET NETO TERIKAT PERMANEN</td>{!! $baris3($nol) !!}</tr>
    </tbody>
</table>
