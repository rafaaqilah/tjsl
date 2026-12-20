@php
    use App\Support\Fungsi;
    $bobot = collect(config('tjsl.kolektibilitas'))->map(fn ($a) => $a['bobot']);
    $totalSaldo = $rekapKategori->sum('saldo');
    $tertimbang = $rekapKategori->map(fn ($r, $k) => intdiv($r["saldo"] * $bobot[$k], 100))->sum();
@endphp
<x-layouts.app judul="Kolektibilitas" :subjudul="'Kategori setiap Mitra Binaan per '.Fungsi::tanggal($tanggal, 'd F Y').' · dihitung dari jurnal'">
    @php
        $warnaKol = ['Lancar' => ['#ECFDF5', '#047857', '#A7F3D0'], 'Kurang Lancar' => ['#FFFBEB', '#B45309', '#FDE68A'],
            'Diragukan' => ['#FFF7ED', '#C2410C', '#FED7AA'], 'Macet' => ['#FEF2F2', '#B91C1C', '#FECACA']];
    @endphp
    <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ($rekapKategori as $k => $r)
            @php [$latar, $teks, $garis] = $warnaKol[$k] ?? ['#FFFFFF', '#1B2A6B', '#E2E8F0']; $dipilih = ($filter['kolektibilitas'] ?? null) === $k; @endphp
            <a href="{{ request()->fullUrlWithQuery(['kolektibilitas' => $dipilih ? null : $k]) }}" class="rp-kartu-ringkas"
               style="background: {{ $latar }}; box-shadow: inset 0 0 0 {{ $dipilih ? '2px '.$teks : '1px '.$garis }}">
                <p class="rp-kr-label" style="color: {{ $teks }}; white-space: nowrap">{{ $k }}</p>
                <p class="rp-kr-nilai" style="color: {{ $teks }}">{{ Fungsi::angka($r['saldo']) }}</p>
                <p class="rp-kr-ket">{{ $r['jumlah'] }} mitra · bobot {{ $bobot[$k] }}%</p>
            </a>
        @endforeach
        <div class="rp-kartu-ringkas" style="background: #1B2A6B; color: #fff">
            <p class="rp-kr-label" style="color: #C7D2EE">Tingkat pengembalian</p>
            <p class="rp-kr-nilai">{{ $totalSaldo > 0 ? number_format($tertimbang / $totalSaldo * 100, 2, ',', '.') : '0,00' }}%</p>
            <p class="rp-kr-ket" style="color: #C7D2EE" title="{{ Fungsi::angka($tertimbang) }} ÷ {{ Fungsi::angka($totalSaldo) }}">Saldo tertimbang ÷ total saldo</p>
        </div>
    </div>

    <x-kartu rapat class="mb-6">
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-slate-100 px-6 py-4">
            <x-field name="tanggal" label="Per tanggal" jenis="date" :value="$tanggal" />
            <x-pilih-wilayah :provinsi="$filter['provinsi'] ?? null" :kabupaten="$filter['kabupaten'] ?? null" :wajib="false" kosong="Semua" />
            <x-field name="sektor" label="Sektor" jenis="select" kosong="Semua" :value="$filter['sektor'] ?? null" :opsi="array_combine(config('tjsl.sektor'), config('tjsl.sektor'))" class="w-40" />
            <x-field name="tampilan" label="Tampilkan" jenis="select" :kosong="false" :value="$filter['tampilan']" :opsi="['mitra' => 'Per Mitra', 'wilayah' => 'Rekap per Wilayah']" class="w-48" />
                        <x-field name="kolektibilitas" label="Kategori" jenis="select" kosong="Semua" :value="$filter['kolektibilitas'] ?? null" :opsi="array_combine($kategori, $kategori)" class="w-40" />
            <x-field name="cari" label="Cari" :value="$filter['cari'] ?? null" class="w-44" />
            <x-tombol-filter />
            <div class="relative" x-data="{ buka: false }" x-on:click.outside="buka = false">
                <x-tombol type="button" varian="hantu" ikon="cetak" x-on:click="buka = ! buka">Cetak ▾</x-tombol>
                <div x-show="buka" x-cloak class="absolute right-0 z-30 mt-2 w-72 overflow-hidden rounded-2xl bg-white py-2" style="box-shadow: 0 0 0 1px #E2E8F0, 0 18px 40px -12px rgba(15,23,42,.3)">
                    @foreach ([
                        'pilihan' => ['Cetak sesuai pilihan', 'Daftar mitra sesuai filter yang dipilih'],
                        'lokasi' => ['Cetak kolektibilitas per lokasi', 'Rekap per provinsi & kabupaten/kota'],
                        'kolektibilitas' => ['Cetak kolektibilitas', 'Rekap per kategori + tingkat pengembalian'],
                        'sektor' => ['Cetak kolektibilitas per sektor', 'Rekap per sektor usaha'],
                        'semua' => ['Cetak kolektibilitas semua Mitra Binaan', 'Seluruh mitra berjalan, tanpa filter'],
                    ] as $jenisC => [$labelC, $ketC])
                        <a href="{{ request()->fullUrlWithQuery(['cetak' => $jenisC, 'unduh' => null]) }}" target="_blank" class="block px-4 py-2.5 hover:bg-slate-50">
                            <span class="block text-sm font-semibold text-navy-800">{{ $labelC }}</span>
                            <span class="block text-xs text-slate-500">{{ $ketC }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
            <x-tombol :href="request()->fullUrlWithQuery(['unduh' => 'excel'])" varian="sukses" ikon="unduh">Unduh Excel</x-tombol>
        </form>
        @if ($filter['tampilan'] === 'mitra')
        <p class="border-b border-slate-100 px-6 py-3 text-xs text-slate-500">Klik nomor kontrak atau nama mitra untuk melihat overview pembayaran cicilannya.</p>
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>NK</th><th>Nama</th><th>Wilayah</th><th>Sektor</th><th class="angka">Angsuran/bln</th><th class="angka">Saldo pokok</th><th class="angka">Tunggakan</th><th class="angka">Bln tunggak</th><th class="angka">Telat (hari)</th><th>Kategori</th><th>Telepon</th></tr></thead>
                <tbody>
                    @forelse ($daftar as $b)
                        @php [$k, $p] = [$b['kontrak'], $b['posisi']]; @endphp
                        <tr>
                            <td><a class="tautan" href="{{ route('kolektibilitas.lihat', ['kontrak' => $k->no_kontrak, 'tanggal' => $tanggal]) }}">{{ $k->no_kontrak }}</a></td>
                            <td style="min-width: 150px"><a href="{{ route('kolektibilitas.lihat', ['kontrak' => $k->no_kontrak, 'tanggal' => $tanggal]) }}" class="rp-utama hover:underline">{{ $k->nama_mitra }}</a></td>
                            <td>{{ $k->kabupaten }}<p class="text-xs text-slate-500">{{ $k->provinsi }}</p></td>
                            <td>{{ $k->sektor }}</td>
                            <td class="angka">{{ Fungsi::angka($k->angsuran_bulanan) }}</td>
                            <td class="angka">{{ Fungsi::angka($p['saldo_pokok']) }}</td>
                            <td class="angka text-inti-700">{{ $p['tunggakan'] ? Fungsi::angka($p['tunggakan']) : '–' }}</td>
                            <td class="angka">{{ $p['bulan_tunggak'] ?: '–' }}</td>
                            <td class="angka font-semibold">{{ $p['telat'] }}</td>
                            <td><x-status :nilai="$p['kolektibilitas']" /></td>
                            <td class="whitespace-nowrap text-xs">{{ $k->no_telp ?: '–' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="py-10 text-center text-slate-500">Tidak ada piutang berjalan pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @else
        <div class="border-b border-slate-100 px-6 py-3">
            <p class="font-semibold text-navy-800">Rekap per wilayah</p>
            <p class="text-xs text-slate-500">Saldo pokok per kategori kolektibilitas · klik kabupaten/kota untuk melihat daftar mitranya</p>
        </div>
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>Provinsi</th><th>Kabupaten/kota</th><th class="angka">Mitra</th>@foreach ($kategori as $k)<th class="angka">{{ $k }}</th>@endforeach<th class="angka">Jumlah</th></tr></thead>
                <tbody>
                    @forelse ($rekapWilayah as $r)
                        <tr>
                            <td>{{ $r['provinsi'] }}</td>
                            <td><a class="tautan" href="{{ request()->fullUrlWithQuery(['tampilan' => 'mitra', 'provinsi' => $r['provinsi'], 'kabupaten' => $r['kabupaten']]) }}">{{ $r['kabupaten'] }}</a></td>
                            <td class="angka">{{ $r['jumlah'] }}</td>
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
        @endif
    </x-kartu>
</x-layouts.app>
