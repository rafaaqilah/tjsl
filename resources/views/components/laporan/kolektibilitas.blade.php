@props(['data', 'sampai'])
@php use App\Support\Fungsi as F; $kolom = ['pinjaman_pokok', 'pinjaman_jasa', 'pinjaman_jumlah', 'angsuran_pokok', 'angsuran_jasa', 'angsuran_jumlah', 'saldo_pokok', 'saldo_jasa', 'saldo_jumlah']; $no = 0; @endphp
<p class="mb-2 text-center text-sm font-bold">Tingkat Pengembalian Pinjaman Mitra Binaan · Per {{ F::tanggal($sampai, 'd/m/Y') }}</p>
<div class="overflow-x-auto">
    <table class="tabel tabel-rapat tabel-laporan">
        <thead>
            <tr><th rowspan="2">No</th><th rowspan="2">NK</th><th rowspan="2">Nama</th><th rowspan="2">Lokasi</th><th rowspan="2">Thn</th><th rowspan="2">M_Cicil</th>
                <th colspan="3" class="!text-center">Pinjaman</th><th colspan="3" class="!text-center">Angsuran</th><th colspan="3" class="!text-center">Saldo</th><th rowspan="2" class="angka">Telat</th></tr>
            <tr>@for ($i = 0; $i < 3; $i++)<th class="angka">Pokok</th><th class="angka">Jasa</th><th class="angka">Jumlah</th>@endfor</tr>
        </thead>
        <tbody>
            @forelse ($data['kelompok'] as $kategori => $perSektor)
                <tr class="baris-judul"><td colspan="16">{{ $kategori }}</td></tr>
                @foreach ($perSektor as $sektor => $daftar)
                    <tr class="baris-subjudul"><td colspan="16" class="pl-6">Sektor {{ $sektor }}</td></tr>
                    @foreach ($daftar as $b)
                        @php [$k, $p] = [$b['kontrak'], $b['posisi']]; @endphp
                        <tr>
                            <td>{{ ++$no }}</td><td>{{ $k->no_kontrak }}</td><td class="whitespace-nowrap">{{ $k->nama_mitra }}</td><td class="whitespace-nowrap">{{ $k->kabupaten }}</td>
                            <td>{{ $k->tanggal_kontrak->year }}</td><td class="whitespace-nowrap">{{ $k->mulai_cicil->format('d/m/Y') }}</td>
                            @foreach ($kolom as $kol)<td class="angka">{{ F::angka($p[$kol]) }}</td>@endforeach
                            <td class="angka">{{ $p['telat'] }}</td>
                        </tr>
                    @endforeach
                @endforeach
                @php $sub = collect($perSektor)->flatten(1); @endphp
                <tr class="baris-jumlah"><td colspan="6">{{ $sub->count() }} · JUMLAH {{ $kategori }}</td>@foreach ($kolom as $kol)<td class="angka">{{ F::angka($sub->sum("posisi.{$kol}")) }}</td>@endforeach<td></td></tr>
            @empty
                <tr><td colspan="16" class="py-8 text-center text-slate-500">Tidak ada piutang berjalan.</td></tr>
            @endforelse
        </tbody>
        @if ($data['jumlah'])
            <tfoot><tr class="baris-total"><td colspan="6">T O T A L {{ $data['jumlah'] }}</td>@foreach ($kolom as $kol)<td class="angka">{{ F::angka($data['total'][$kol]) }}</td>@endforeach<td></td></tr></tfoot>
        @endif
    </table>
</div>
