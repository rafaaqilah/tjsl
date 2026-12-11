@props(['kolom', 'periode' => 'bulan'])
@php use App\Support\Fungsi as F; @endphp
<tr>
    <th>Uraian</th>
    <th class="angka">{{ $periode === 'triwulan' ? 'Triwulan' : 'Bln' }} {{ F::tanggal($kolom[0][1], $periode === 'triwulan' ? 'Y' : 'M Y') }}</th>
    <th class="angka">SD {{ F::tanggal($kolom[1][1], 'M Y') }}</th>
    <th class="angka">31 Des {{ \Illuminate\Support\Carbon::parse($kolom[2][1])->year }}</th>
</tr>
