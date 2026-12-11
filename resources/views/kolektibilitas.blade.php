@php
    use App\Support\Fungsi;
    $bobot = collect(config('tjsl.kolektibilitas'))->map(fn ($a) => $a['bobot']);
    $totalSaldo = $rekapKategori->sum('saldo');
    $tertimbang = $rekapKategori->map(fn ($r, $k) => intdiv($r["saldo"] * $bobot[$k], 100))->sum();
@endphp
<x-layouts.app judul="Kolektibilitas" :subjudul="'Kategori setiap Mitra Binaan per '.Fungsi::tanggal($tanggal, 'd F Y').' · dihitung dari jurnal'">
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ($rekapKategori as $k => $r)
            <a href="{{ request()->fullUrlWithQuery(['kolektibilitas' => $k]) }}" @class(['rounded-3xl bg-kertas p-5 shadow-sm ring-1 transition hover:ring-navy-300', 'ring-2 ring-navy-800' => ($filter['kolektibilitas'] ?? null) === $k, 'ring-slate-200/70' => ($filter['kolektibilitas'] ?? null) !== $k])>
                <div class="flex items-center justify-between"><x-status :nilai="$k" /><span class="text-xs text-slate-500">bobot {{ $bobot[$k] }}%</span></div>
                <p class="mt-3 text-xl font-bold tabular-nums text-navy-800">{{ Fungsi::angka($r['saldo']) }}</p>
                <p class="text-xs text-slate-500">{{ $r['jumlah'] }} mitra</p>
            </a>
        @endforeach
        <div class="rounded-3xl bg-navy-800 p-5 text-white shadow-sm">
            <p class="text-sm text-navy-200">Tingkat pengembalian (tertimbang)</p>
            <p class="mt-2 text-2xl font-bold tabular-nums">{{ $totalSaldo > 0 ? number_format($tertimbang / $totalSaldo * 100, 2, ',', '.') : '0,00' }}%</p>
            <p class="text-xs text-navy-200">{{ Fungsi::angka($tertimbang) }} ÷ {{ Fungsi::angka($totalSaldo) }}</p>
        </div>
    </div>

    <x-kartu rapat class="mb-6">
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-slate-100 px-6 py-4">
            <x-field name="tanggal" label="Per tanggal" jenis="date" :value="$tanggal" />
            <x-pilih-wilayah :provinsi="$filter['provinsi'] ?? null" :kabupaten="$filter['kabupaten'] ?? null" :wajib="false" kosong="Semua" />
            <x-field name="sektor" label="Sektor" jenis="select" kosong="Semua" :value="$filter['sektor'] ?? null" :opsi="array_combine(config('tjsl.sektor'), config('tjsl.sektor'))" class="w-40" />
            <x-field name="kolektibilitas" label="Kategori" jenis="select" kosong="Semua" :value="$filter['kolektibilitas'] ?? null" :opsi="array_combine($kategori, $kategori)" class="w-40" />
            <x-field name="cari" label="Cari" :value="$filter['cari'] ?? null" class="w-44" />
            <x-tombol-filter />
            <x-tombol type="button" varian="hantu" ikon="cetak" x-data x-on:click="window.print()">Cetak</x-tombol>
            <x-tombol :href="request()->fullUrlWithQuery(['unduh' => 'excel'])" varian="sukses" ikon="unduh">Unduh Excel</x-tombol>
        </form>
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>NK</th><th>Nama</th><th>Wilayah</th><th>Sektor</th><th class="angka">Angsuran/bln</th><th class="angka">Saldo pokok</th><th class="angka">Tunggakan</th><th class="angka">Bln tunggak</th><th class="angka">Telat (hari)</th><th>Kategori</th><th>Telepon</th></tr></thead>
                <tbody>
                    @forelse ($daftar as $b)
                        @php [$k, $p] = [$b['kontrak'], $b['posisi']]; @endphp
                        <tr>
                            <td><a class="tautan" href="{{ route('kartu-piutang', ['kontrak' => $k->no_kontrak, 'tanggal' => $tanggal]) }}">{{ $k->no_kontrak }}</a></td>
                            <td>{{ $k->nama_mitra }}</td>
                            <td>{{ $k->kabupaten }}<p class="text-xs text-slate-500">{{ $k->provinsi }}</p></td>
                            <td>{{ $k->sektor }}</td>
                            <td class="angka">{{ Fungsi::angka($k->angsuran_bulanan) }}</td>
                            <td class="angka">{{ Fungsi::angka($p['saldo_pokok']) }}</td>
                            <td class="angka text-inti-700">{{ $p['tunggakan'] ? Fungsi::angka($p['tunggakan']) : '–' }}</td>
                            <td class="angka">{{ $p['bulan_tunggak'] ?: '–' }}</td>
                            <td class="angka font-semibold">{{ $p['telat'] }}</td>
                            <td><x-status :nilai="$p['kolektibilitas']" /></td>
                            <td class="whitespace-nowrap text-xs">{{ $k->no_telp }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="py-10 text-center text-slate-500">Tidak ada piutang berjalan pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-kartu>

    <x-kartu judul="Rekap per wilayah" keterangan="Saldo pokok per kategori kolektibilitas" rapat>
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>Provinsi</th><th>Kabupaten/kota</th><th class="angka">Mitra</th>@foreach ($kategori as $k)<th class="angka">{{ $k }}</th>@endforeach<th class="angka">Jumlah</th></tr></thead>
                <tbody>
                    @forelse ($rekapWilayah as $r)
                        <tr>
                            <td>{{ $r['provinsi'] }}</td><td>{{ $r['kabupaten'] }}</td><td class="angka">{{ $r['jumlah'] }}</td>
                            @foreach ($kategori as $k)<td class="angka">{{ $r[$k] ? Fungsi::angka($r[$k]) : '–' }}</td>@endforeach
                            <td class="angka font-semibold">{{ Fungsi::angka($r['saldo']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ 4 + count($kategori) }}" class="py-8 text-center text-slate-500">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
                @if ($rekapWilayah->isNotEmpty())
                    <tfoot class="bg-slate-50 font-semibold"><tr><td colspan="2" class="px-3 py-2.5">Jumlah</td><td class="angka px-3">{{ $rekapWilayah->sum('jumlah') }}</td>
                        @foreach ($kategori as $k)<td class="angka px-3">{{ Fungsi::angka($rekapWilayah->sum($k)) }}</td>@endforeach
                        <td class="angka px-3">{{ Fungsi::angka($rekapWilayah->sum('saldo')) }}</td></tr></tfoot>
                @endif
            </table>
        </div>
    </x-kartu>
</x-layouts.app>
