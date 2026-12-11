@props(['data'])
@php
    use App\Support\Fungsi as F;
    $n = fn ($v) => F::angka($v);
    $kelompok = function (string $judul, array $isi) use ($n) {
        return ['judul' => $judul, 'isi' => $isi];
    };
@endphp
<table class="tabel tabel-laporan">
    <thead><tr><th>Uraian</th><th class="angka">{{ F::tanggal($data['kolom'][0], 'd M Y') }}</th><th class="angka">{{ F::tanggal($data['kolom'][1], 'd M Y') }}</th></tr></thead>
    <tbody>
        <tr class="baris-judul"><td colspan="3">ASET</td></tr>
        @foreach ([['Aset Lancar', $data['aset_lancar']], ['Aset Tetap Bersih', $data['aset_tetap']], ['Aset Lain-lain', $data['aset_lain']]] as [$judul, $isi])
            <tr class="baris-subjudul"><td colspan="3">{{ $judul }}</td></tr>
            @foreach ($isi['baris'] as $i => $b)
                <tr><td class="pl-8">{{ $i + 1 }}&nbsp;&nbsp;{{ $b['nama'] }}</td><td class="angka">{{ $n($b['nilai'][0]) }}</td><td class="angka">{{ $n($b['nilai'][1]) }}</td></tr>
            @endforeach
            <tr class="baris-jumlah"><td>Jumlah {{ $judul }}</td><td class="angka">{{ $n($isi['jumlah'][0]) }}</td><td class="angka">{{ $n($isi['jumlah'][1]) }}</td></tr>
        @endforeach
        <tr class="baris-total"><td>JUMLAH ASET</td><td class="angka">{{ $n($data['jumlah_aset'][0]) }}</td><td class="angka">{{ $n($data['jumlah_aset'][1]) }}</td></tr>

        <tr class="baris-judul"><td colspan="3">LIABILITAS DAN ASET NETO</td></tr>
        <tr class="baris-subjudul"><td colspan="3">LIABILITAS</td></tr>
        @foreach ([['Liabilitas Jangka Pendek', $data['liabilitas_pendek']], ['Liabilitas Jangka Panjang', $data['liabilitas_panjang']]] as [$judul, $isi])
            <tr><td class="pl-6 font-semibold">{{ $judul }}</td><td></td><td></td></tr>
            @foreach ($isi['baris'] as $i => $b)
                <tr><td class="pl-10">{{ $i + 1 }}&nbsp;&nbsp;{{ $b['nama'] }}</td><td class="angka">{{ $n($b['nilai'][0]) }}</td><td class="angka">{{ $n($b['nilai'][1]) }}</td></tr>
            @endforeach
        @endforeach
        <tr class="baris-jumlah"><td>JUMLAH LIABILITAS</td><td class="angka">{{ $n($data['jumlah_liabilitas'][0]) }}</td><td class="angka">{{ $n($data['jumlah_liabilitas'][1]) }}</td></tr>
        <tr class="baris-subjudul"><td colspan="3">ASET NETO</td></tr>
        @foreach ($data['aset_neto']['baris'] as $i => $b)
            <tr><td class="pl-8">{{ $i + 1 }}&nbsp;&nbsp;{{ $b['nama'] }}</td><td class="angka">{{ $n($b['nilai'][0]) }}</td><td class="angka">{{ $n($b['nilai'][1]) }}</td></tr>
        @endforeach
        <tr class="baris-jumlah"><td>JUMLAH ASET NETO</td><td class="angka">{{ $n($data['aset_neto']['jumlah'][0]) }}</td><td class="angka">{{ $n($data['aset_neto']['jumlah'][1]) }}</td></tr>
        <tr class="baris-total"><td>JUMLAH LIABILITAS DAN ASET NETO</td><td class="angka">{{ $n($data['jumlah_pasiva'][0]) }}</td><td class="angka">{{ $n($data['jumlah_pasiva'][1]) }}</td></tr>
    </tbody>
</table>
<p class="mt-2 text-xs {{ $data['seimbang'] ? 'text-emerald-700' : 'text-inti-700' }} print:hidden">{{ $data['seimbang'] ? 'Cek: jumlah aset = jumlah liabilitas dan aset neto.' : 'Tidak seimbang: periksa jurnal.' }}</p>
