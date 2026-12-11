@php
    use App\Support\Fungsi;
    $bulanOpsi = collect(range(1, 12))->mapWithKeys(fn ($b) => [$b => Fungsi::tanggal(\Illuminate\Support\Carbon::create(2000, $b, 1), 'F')])->all();
    $tahunOpsi = collect(range(now()->year, now()->year - 6))->mapWithKeys(fn ($t) => [$t => $t])->all();
@endphp
<x-layouts.app judul="Rekap Penerimaan" :subjudul="'Penerimaan angsuran Mitra Binaan · '.$judulPeriode">
    {{-- Filter bulanan / tahunan --}}
    <x-kartu class="mb-6 print:hidden" rapat>
        <form method="GET" class="flex flex-wrap items-end gap-3 px-6 py-4" x-data="{ mode: '{{ $mode }}' }">
            <div>
                <span class="mb-1.5 block text-sm font-medium text-slate-700">Rekap</span>
                <div class="inline-flex min-h-11 rounded-xl bg-slate-100 p-1 ring-1 ring-slate-200" role="radiogroup">
                    @foreach (['bulanan' => 'Bulanan', 'tahunan' => 'Tahunan'] as $nilaiMode => $namaMode)
                        <label class="cursor-pointer">
                            <input type="radio" name="mode" value="{{ $nilaiMode }}" x-model="mode" class="peer sr-only" @checked($mode === $nilaiMode)>
                            <span class="flex h-9 items-center rounded-lg px-4 text-sm font-semibold text-slate-600 transition peer-checked:bg-navy-800 peer-checked:text-white peer-checked:shadow-sm">{{ $namaMode }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="w-44" x-show="mode === 'bulanan'" @if ($mode !== 'bulanan') x-cloak @endif>
                <label for="f-bulan" class="mb-1.5 block text-sm font-medium text-slate-700">Bulan</label>
                <select id="f-bulan" name="bulan" :disabled="mode !== 'bulanan'" class="block min-h-11 w-full rounded-xl border-0 px-3.5 text-sm shadow-sm ring-1 ring-inset ring-slate-300">
                    @foreach ($bulanOpsi as $b => $nama)<option value="{{ $b }}" @selected($bulan === $b)>{{ $nama }}</option>@endforeach
                </select>
            </div>
            <x-field name="tahun" label="Tahun" jenis="select" :kosong="false" :value="$tahun" :opsi="$tahunOpsi" class="w-32" />
            <x-tombol type="submit" ikon="cari">Tampilkan</x-tombol>
            <x-tombol type="button" varian="sekunder" ikon="cetak" onclick="window.print()">Cetak</x-tombol>
            <x-tombol :href="request()->fullUrlWithQuery(['unduh' => 'excel'])" varian="sukses" ikon="unduh">Unduh Excel</x-tombol>
        </form>
    </x-kartu>

    {{-- Ringkasan --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4 print:hidden">
        @foreach ([['Total diterima', Fungsi::rupiah($total['jumlah']), $total['transaksi'].' transaksi · '.$total['mitra'].' mitra', 'bg-navy-800 text-white', 'text-navy-200'],
                   ['Pokok', Fungsi::rupiah($total['pokok']), 'Pengembalian pinjaman', 'bg-kertas ring-1 ring-slate-200', 'text-slate-500'],
                   ['Jasa', Fungsi::rupiah($total['jasa']), 'Jasa administrasi pinjaman', 'bg-kertas ring-1 ring-slate-200', 'text-slate-500'],
                   ['Kelebihan bayar', Fungsi::rupiah($total['lebih']), 'Dicatat sebagai titipan', 'bg-kertas ring-1 ring-slate-200', 'text-slate-500']] as [$label, $angka, $ket, $warna, $warnaKet])
            <div class="rounded-3xl p-5 shadow-sm {{ $warna }}">
                <p class="text-sm font-medium {{ $warnaKet }}">{{ $label }}</p>
                <p class="mt-1 text-xl font-bold tabular-nums">{{ $angka }}</p>
                <p class="mt-1 text-xs {{ $warnaKet }}">{{ $ket }}</p>
            </div>
        @endforeach
    </div>

    <x-kartu rapat>
        <x-laporan.kop judul="Rekap Penerimaan Angsuran Mitra Binaan" :periode="$judulPeriode" class="mb-4" />
        <div class="overflow-x-auto px-6 pb-6">
            @if ($mode === 'tahunan')
                <table class="tabel ring-1 ring-slate-200">
                    <thead><tr><th>Bulan</th><th class="angka">Transaksi</th><th class="angka">Mitra</th><th class="angka">Pokok</th><th class="angka">Jasa</th><th class="angka">Lebih bayar</th><th class="angka">Jumlah diterima</th></tr></thead>
                    <tbody>
                        @foreach ($perBulan as $r)
                            <tr @class(['text-slate-400' => ! $r['transaksi']])>
                                <td>@if ($r['transaksi'])<a class="tautan" href="{{ route('rekap-penerimaan', ['mode' => 'bulanan', 'tahun' => $tahun, 'bulan' => $r['bulan']]) }}">{{ $r['nama'] }}</a>@else{{ $r['nama'] }}@endif</td>
                                <td class="angka">{{ $r['transaksi'] ?: '–' }}</td>
                                <td class="angka">{{ $r['mitra'] ?: '–' }}</td>
                                <td class="angka">{{ $r['pokok'] ? Fungsi::angka($r['pokok']) : '–' }}</td>
                                <td class="angka">{{ $r['jasa'] ? Fungsi::angka($r['jasa']) : '–' }}</td>
                                <td class="angka">{{ $r['lebih'] ? Fungsi::angka($r['lebih']) : '–' }}</td>
                                <td class="angka font-semibold text-slate-900">{{ $r['jumlah'] ? Fungsi::angka($r['jumlah']) : '–' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-navy-800 font-bold text-white">
                        <tr><td class="px-3 py-3">Jumlah {{ $tahun }}</td><td class="angka px-3">{{ $total['transaksi'] }}</td><td class="angka px-3">{{ $total['mitra'] }}</td>
                            <td class="angka px-3">{{ Fungsi::angka($total['pokok']) }}</td><td class="angka px-3">{{ Fungsi::angka($total['jasa']) }}</td>
                            <td class="angka px-3">{{ Fungsi::angka($total['lebih']) }}</td><td class="angka px-3">{{ Fungsi::angka($total['jumlah']) }}</td></tr>
                    </tfoot>
                </table>
                <p class="mt-3 text-xs text-slate-500 print:hidden">Klik nama bulan untuk melihat rincian transaksinya.</p>
            @else
                <table class="tabel ring-1 ring-slate-200">
                    <thead><tr><th>Tanggal</th><th>No bukti</th><th>NK</th><th>Nama</th><th>Wilayah</th><th class="angka">Pokok</th><th class="angka">Jasa</th><th class="angka">Lebih</th><th class="angka">Jumlah diterima</th></tr></thead>
                    <tbody>
                        @forelse ($transaksi as $t)
                            <tr>
                                <td class="whitespace-nowrap">{{ Fungsi::tanggal($t['tanggal']) }}</td>
                                <td class="whitespace-nowrap font-mono text-xs">{{ $t['no_bukti'] }}</td>
                                <td>@if ($t['no_kontrak'])<a class="tautan" href="{{ route('kartu-piutang', ['kontrak' => $t['no_kontrak']]) }}">{{ $t['no_kontrak'] }}</a>@else–@endif</td>
                                <td>{{ $t['nama'] ?? '–' }}</td>
                                <td class="text-xs">{{ $t['wilayah'] ?? '–' }}</td>
                                <td class="angka">{{ Fungsi::angka($t['pokok']) }}</td>
                                <td class="angka">{{ Fungsi::angka($t['jasa']) }}</td>
                                <td class="angka">{{ $t['lebih'] ? Fungsi::angka($t['lebih']) : '–' }}</td>
                                <td class="angka font-semibold text-slate-900">{{ Fungsi::angka($t['jumlah']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="py-10 text-center text-slate-500">Belum ada penerimaan pada {{ $judulPeriode }}.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($transaksi->isNotEmpty())
                        <tfoot class="bg-navy-800 font-bold text-white">
                            <tr><td colspan="5" class="px-3 py-3">Jumlah ({{ $total['transaksi'] }} transaksi)</td>
                                <td class="angka px-3">{{ Fungsi::angka($total['pokok']) }}</td><td class="angka px-3">{{ Fungsi::angka($total['jasa']) }}</td>
                                <td class="angka px-3">{{ Fungsi::angka($total['lebih']) }}</td><td class="angka px-3">{{ Fungsi::angka($total['jumlah']) }}</td></tr>
                        </tfoot>
                    @endif
                </table>
            @endif
        </div>
    </x-kartu>
</x-layouts.app>
