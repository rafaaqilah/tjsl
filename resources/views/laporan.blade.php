@php
    use App\Support\Fungsi as F;
    $ttd = config('tjsl.penandatangan');
    $rute = ['manajemen' => 'laporan', 'posisi' => 'laporan.posisi', 'aktivitas' => 'laporan.aktivitas', 'arus-kas' => 'laporan.arus-kas', 'kinerja' => 'laporan.kinerja', 'calk' => 'laporan.calk', 'kolektibilitas' => 'laporan.kolektibilitas'][$jenis];
    $bulanOpsi = collect(range(1, 12))->mapWithKeys(fn ($b) => [$b => F::tanggal(\Illuminate\Support\Carbon::create(2000, $b, 1), 'F')])->all();
@endphp
<x-layouts.app :judul="$judul" :subjudul="'Periode '.$judulPeriode.' · dihitung langsung dari jurnal'">
    {{-- Pilihan periode --}}
    <x-kartu class="mb-6 print:hidden" rapat>
        <form method="GET" action="{{ route($rute) }}" data-tanpa-otomatis class="flex flex-wrap items-end gap-3 px-6 py-4" x-data="{ periode: '{{ $periode }}' }">
            <div>
                <span class="mb-1.5 block text-sm font-medium text-slate-700">Periode laporan</span>
                <div class="inline-flex min-h-11 rounded-xl bg-slate-100 p-1 ring-1 ring-slate-200" role="radiogroup">
                    @foreach (['bulan' => 'Bulanan', 'triwulan' => 'Triwulan'] as $nilaiPeriode => $namaPeriode)
                        <label class="cursor-pointer">
                            <input type="radio" name="periode" value="{{ $nilaiPeriode }}" x-model="periode" class="peer sr-only" @checked($periode === $nilaiPeriode)>
                            <span class="flex h-9 items-center rounded-lg px-4 text-sm font-semibold text-slate-600 transition peer-checked:bg-navy-800 peer-checked:text-white peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-navy-300">{{ $namaPeriode }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <x-field name="tahun" label="Tahun" jenis="number" :value="$tahun" class="w-28" />
            <div class="w-44" x-show="periode === 'bulan'">
                <label class="mb-1.5 block text-sm font-medium text-slate-700">Bulan</label>
                <select name="nomor" :disabled="periode !== 'bulan'" class="block min-h-11 w-full rounded-xl border-0 px-3.5 text-sm shadow-sm ring-1 ring-inset ring-slate-300">
                    @foreach ($bulanOpsi as $b => $nama)<option value="{{ $b }}" @selected($periode === 'bulan' && $nomor === $b)>{{ $nama }}</option>@endforeach
                </select>
            </div>
            <div class="w-44" x-show="periode === 'triwulan'" x-cloak>
                <label class="mb-1.5 block text-sm font-medium text-slate-700">Triwulan</label>
                <select name="nomor" :disabled="periode !== 'triwulan'" class="block min-h-11 w-full rounded-xl border-0 px-3.5 text-sm shadow-sm ring-1 ring-inset ring-slate-300">
                    @foreach ([1 => 'I (Jan–Mar)', 2 => 'II (Apr–Jun)', 3 => 'III (Jul–Sep)', 4 => 'IV (Okt–Des)'] as $t => $nama)<option value="{{ $t }}" @selected($periode === 'triwulan' && $nomor === $t)>{{ $nama }}</option>@endforeach
                </select>
            </div>
            @if ($jenis === 'kolektibilitas')
                <x-field name="provinsi" label="Provinsi" jenis="select" kosong="Semua" :value="$filter['provinsi'] ?? null" :opsi="array_combine($p = array_keys(config('tjsl.wilayah')), $p)" class="w-40" />
                <x-field name="sektor" label="Sektor" jenis="select" kosong="Semua" :value="$filter['sektor'] ?? null" :opsi="array_combine(config('tjsl.sektor'), config('tjsl.sektor'))" class="w-36" />
            @endif
            <x-tombol type="submit" ikon="cari">Tampilkan</x-tombol>
            <x-tombol type="button" varian="sekunder" ikon="cetak" onclick="window.print()">Cetak / simpan PDF</x-tombol>
            <x-tombol :href="request()->fullUrlWithQuery(['unduh' => 'excel'])" varian="sukses" ikon="unduh">Unduh Excel</x-tombol>
        </form>
        <div class="flex flex-wrap gap-2 border-t border-slate-100 px-6 py-3 text-xs">
            @foreach (\App\Http\Controllers\LaporanController::JENIS as $kunci => $nama)
                @php $r = ['manajemen' => 'laporan', 'posisi' => 'laporan.posisi', 'aktivitas' => 'laporan.aktivitas', 'arus-kas' => 'laporan.arus-kas', 'kinerja' => 'laporan.kinerja', 'calk' => 'laporan.calk', 'kolektibilitas' => 'laporan.kolektibilitas'][$kunci]; @endphp
                <a href="{{ route($r, ['periode' => $periode, 'tahun' => $tahun, 'nomor' => $nomor]) }}" @class(['rounded-full px-3 py-1.5 font-semibold ring-1', 'bg-navy-800 text-white ring-navy-800' => $kunci === $jenis, 'text-navy-700 ring-slate-300 hover:bg-slate-50' => $kunci !== $jenis])>{{ \Illuminate\Support\Str::before($nama, ' (') }}</a>
            @endforeach
        </div>
    </x-kartu>

    <div class="space-y-6 print:space-y-0">
        @isset($posisi)
            <section class="halaman-laporan"><x-laporan.kepala judul="Laporan Posisi Keuangan" :sampai="$sampai" /><x-laporan.posisi :data="$posisi" /></section>
        @endisset
        @isset($aktivitas)
            <section class="halaman-laporan"><x-laporan.kepala judul="Laporan Aktivitas" :sampai="$sampai" /><x-laporan.aktivitas :data="$aktivitas" :periode="$periode" /></section>
        @endisset
        @isset($arusKas)
            <section class="halaman-laporan"><x-laporan.kepala judul="Laporan Arus Kas" :sampai="$sampai" /><x-laporan.arus-kas :data="$arusKas" :periode="$periode" /></section>
        @endisset
        @isset($kinerja)
            <section class="halaman-laporan"><x-laporan.kepala judul="Kinerja" :sampai="$sampai" /><x-laporan.kinerja :data="$kinerja" /></section>
        @endisset
        @isset($calk)
            <section class="halaman-laporan"><x-laporan.kepala judul="Catatan atas Laporan Keuangan" :sampai="$sampai" /><x-laporan.calk :data="$calk" /></section>
        @endisset
        @isset($kolektibilitas)
            <section class="halaman-laporan"><x-laporan.kolektibilitas :data="$kolektibilitas" :sampai="$sampai" /></section>
        @endisset
        <p class="text-xs text-slate-500 print:hidden">Kode akun dan data contoh masih ILUSTRASI. Gunakan tombol Cetak lalu pilih "Simpan sebagai PDF" untuk membuat berkas PDF.</p>
    </div>
</x-layouts.app>
