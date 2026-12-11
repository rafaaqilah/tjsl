@props(['data'])
@php use App\Support\Fungsi as F; $n = fn ($v) => F::angka($v); [$kini, $lalu] = $data['kolom']; $teks = 'Jumlah tersebut merupakan saldo per '.F::tanggal($kini, 'd M Y').' dan '.F::tanggal($lalu, 'd M Y').' dengan rincian sebagai berikut'; @endphp
<table class="tabel tabel-laporan">
    <thead><tr><th>Uraian</th><th class="angka">{{ F::tanggal($kini, 'd M Y') }}</th><th class="angka">{{ F::tanggal($lalu, 'd M Y') }}</th></tr></thead>
    <tbody>
        @foreach ([...$data['pos'], ...$data['hasil_usaha']] as $pos)
            <tr class="baris-jumlah"><td>{{ $pos['judul'] }}</td><td class="angka">{{ $n($pos['total'][0]) }}</td><td class="angka">{{ $n($pos['total'][1]) }}</td></tr>
            <tr><td colspan="3" class="text-xs italic text-slate-500">{{ $teks }}</td></tr>
            @foreach ($pos['rincian'] as [$nama, $nilai])
                <tr><td class="pl-8">{{ $nama }}</td><td class="angka">{{ $n($nilai[0]) }}</td><td class="angka">{{ $n($nilai[1]) }}</td></tr>
            @endforeach
        @endforeach
    </tbody>
</table>
<p class="mt-2 text-xs text-slate-500">Pendapatan dan beban: kolom pertama s.d. {{ F::tanggal($kini, 'd M Y') }} (sejak awal tahun), kolom kedua satu tahun penuh sebelumnya. Rincian piutang per sektor dari jurnal yang bernomor kontrak.</p>
