@php
    use App\Support\Fungsi;
    use App\Models\Akun;
    $t = $neraca['total'];
    $kolom = ['awal_debet', 'awal_kredit', 'debet', 'kredit', 'akhir_debet', 'akhir_kredit'];
    $judulPeriode = Fungsi::tanggal($periode.'-01', 'F Y');
    $akhirBulan = \Illuminate\Support\Carbon::parse($periode.'-01')->endOfMonth()->toDateString();
    // Kelompokkan per golongan sesuai urutan bagan akun
    $urut = fn ($gol) => ($i = array_search($gol, Akun::GOLONGAN, true)) === false ? 99 : $i;
    $perGolongan = collect($neraca['baris'])->groupBy(fn ($b) => $b['akun']->golongan)->sortBy(fn ($isi, $gol) => $urut($gol));
    // Bila ada nilai bersen, semua angka ditulis 2 desimal supaya titik ribuan tetap sejajar
    $adaSen = collect($neraca['baris'])->flatMap(fn ($b) => array_map(fn ($k) => $b[$k], $kolom))->contains(fn ($v) => $v % 100 !== 0);
    $tulis = fn (int $v) => $v === 0 ? '–' : ($adaSen ? number_format($v / 100, 2, ',', '.') : Fungsi::angka($v));
    // Urutan kolom angka; null = kolom jeda kosong antar kelompok (pengganti garis)
    $susunan = ['awal_debet', 'awal_kredit', null, 'debet', 'kredit', null, 'akhir_debet', 'akhir_kredit'];
@endphp
<x-layouts.app judul="Neraca Saldo" :subjudul="'Periode '.$judulPeriode.' · saldo awal + mutasi = saldo akhir'">
    <x-kartu rapat>
        <div class="flex flex-wrap items-end justify-between gap-3 px-6 py-4 print:hidden">
            <form method="GET" class="flex flex-wrap items-end gap-3">
                <x-field name="periode" label="Periode (bulan)" jenis="month" :value="$periode" />
                <x-tombol type="submit" ikon="cari">Tampilkan</x-tombol>
                <x-tombol type="button" varian="sekunder" ikon="cetak" x-data x-on:click="window.print()">Cetak</x-tombol>
                <x-tombol :href="request()->fullUrlWithQuery(['unduh' => 'excel'])" varian="sukses" ikon="unduh">Unduh Excel</x-tombol>
            </form>
            <x-status :nilai="$neraca['seimbang'] ? 'Lancar' : 'Macet'">{{ $neraca['seimbang'] ? 'Debet = Kredit (seimbang)' : 'Tidak seimbang' }}</x-status>
        </div>

        <x-laporan.kop judul="Neraca Saldo" :periode="'Periode '.$judulPeriode.' (1 – '.Fungsi::tanggal($akhirBulan, 'd F Y').')'" />

        <div class="overflow-x-auto px-6 pb-8 pt-6">
            {{-- Kolom angka lebar tetap + kolom jeda kosong antar kelompok: semua nominal rata kanan dan sejajar --}}
            <table class="w-full min-w-[65rem] table-fixed border-separate border-spacing-0 text-sm tabular-nums">
                <colgroup>
                    <col style="width: 4.75rem"><col>
                    @foreach ($susunan as $kol)<col style="width: {{ $kol ? '7.5rem' : '0.5rem' }}">@endforeach
                </colgroup>
                <thead>
                    <tr class="text-[11px] font-semibold uppercase tracking-wider">
                        <th rowspan="2" class="px-3 pb-3 text-left align-bottom text-slate-500">Kode</th>
                        <th rowspan="2" class="px-3 pb-3 text-left align-bottom text-slate-500">Nama akun</th>
                        <th colspan="2" class="px-3 pb-1 text-center text-slate-600">Saldo awal</th><th></th>
                        <th colspan="2" class="px-3 pb-1 text-center text-navy-700">Mutasi</th><th></th>
                        <th colspan="2" class="px-3 pb-1 text-center text-emerald-700">Saldo akhir</th>
                    </tr>
                    <tr class="text-[11px] font-medium uppercase tracking-wider text-slate-400">
                        @foreach ($susunan as $kol)
                            @if ($kol)<th class="px-3 pb-3 text-right">{{ str_ends_with($kol, 'kredit') ? 'Kredit' : 'Debet' }}</th>@else<th></th>@endif
                        @endforeach
                    </tr>
                </thead>
                @forelse ($perGolongan as $golongan => $daftar)
                    <tbody>
                        <tr><td colspan="10" class="px-3 pb-2 pt-5 text-xs font-bold uppercase tracking-wider text-navy-800">{{ $golongan }}</td></tr>
                        @foreach ($daftar as $i => $b)
                            @php $latar = $i % 2 === 0 ? 'bg-slate-100/70' : ''; @endphp
                            <tr>
                                <td class="whitespace-nowrap rounded-l-lg px-3 py-2.5 text-slate-500 {{ $latar }}">{{ $b['akun']->kode }}</td>
                                <td class="px-3 py-2.5 text-slate-800 {{ $latar }}">
                                    <a class="hover:text-navy-700 hover:underline" href="{{ route('buku-besar', ['akun' => $b['akun']->kode, 'dari' => $periode.'-01', 'sampai' => $akhirBulan]) }}">{{ $b['akun']->nama }}</a>
                                </td>
                                @foreach ($susunan as $kol)
                                    @if ($kol)
                                        <td @class(['whitespace-nowrap px-3 py-2.5 text-right', $latar, 'rounded-r-lg' => $loop->last,
                                                    'text-slate-300' => ! $b[$kol],
                                                    'text-slate-700' => $b[$kol] && ! str_starts_with($kol, 'akhir'),
                                                    'font-semibold text-slate-900' => $b[$kol] && str_starts_with($kol, 'akhir')])>{{ $tulis($b[$kol]) }}</td>
                                    @else
                                        <td class="{{ $latar }}"></td>
                                    @endif
                                @endforeach
                            </tr>
                        @endforeach
                        <tr class="font-semibold">
                            <td></td>
                            <td class="px-3 pt-3 text-xs uppercase tracking-wide text-slate-500">Jumlah {{ $golongan }}</td>
                            @foreach ($susunan as $kol)
                                @if ($kol)
                                    @php $jml = $daftar->sum($kol); @endphp
                                    <td @class(['whitespace-nowrap px-3 pt-3 text-right', 'text-navy-800' => $jml, 'text-slate-300' => ! $jml])>{{ $tulis($jml) }}</td>
                                @else
                                    <td></td>
                                @endif
                            @endforeach
                        </tr>
                    </tbody>
                @empty
                    <tbody><tr><td colspan="10" class="py-10 text-center text-slate-500">Belum ada saldo atau mutasi pada periode ini.</td></tr></tbody>
                @endforelse
                <tfoot>
                    <tr><td colspan="10" class="h-6"></td></tr>
                    <tr class="font-bold text-white">
                        <td colspan="2" class="rounded-l-xl bg-navy-800 px-3 py-3.5 uppercase tracking-wide">Total</td>
                        @foreach ($susunan as $kol)
                            <td @class(['bg-navy-800 py-3.5', 'whitespace-nowrap px-3 text-right' => $kol, 'rounded-r-xl' => $loop->last])>{{ $kol ? $tulis($t[$kol]) : '' }}</td>
                        @endforeach
                    </tr>
                </tfoot>
            </table>
            <p class="mt-4 text-xs text-slate-500 print:hidden">Angka dalam Rupiah. Klik nama akun untuk melihat rinciannya di Buku Besar. Tanda “–” berarti tidak ada saldo/mutasi.</p>
        </div>
    </x-kartu>
</x-layouts.app>
