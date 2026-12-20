@php
    use App\Support\Fungsi;
    $pengguna = auth()->user();
    $warnaKategori = ['Lancar' => 'bg-emerald-500', 'Kurang Lancar' => 'bg-amber-400', 'Diragukan' => 'bg-orange-500', 'Macet' => 'bg-inti-600'];
    $totalKategori = max(1, collect($perKolektibilitas)->sum('saldo'));
    $mgr = $manager !== null;
    // Manager tidak membuka menu Kolektibilitas operasional; arahkan ke Laporan Kolektibilitas
    $ruteKolektibilitas = $mgr ? 'laporan.kolektibilitas' : 'kolektibilitas';
@endphp
<x-layouts.app :judul="$mgr ? 'Dashboard Manager' : 'Dashboard Tim TJSL'" :subjudul="'Posisi '.Fungsi::tanggal(now(), 'l, d F Y').' · angka langsung dari jurnal, tanpa menunggu tutup bulan'">

    {{-- Pintasan: entry untuk staf, laporan untuk Manager --}}
    <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @php
            $pintasan = $mgr ? [
                ['Posisi Keuangan', 'Bulanan / triwulan, siap cetak', 'laporan.posisi', 'gedung'],
                ['Neraca Saldo', 'Saldo awal, mutasi, saldo akhir', 'neraca-saldo', 'timbangan'],
                ['Rekap Penerimaan', 'Angsuran masuk per bulan / tahun', 'rekap-penerimaan', 'uang'],
                ['Laporan Kolektibilitas', 'Tingkat pengembalian pinjaman', 'laporan.kolektibilitas', 'grafik'],
            ] : array_values(array_filter([
                $pengguna->punyaPeran('Staf Operasional', 'Staf Akuntansi') ? ['Entry Cicilan', 'Catat uang masuk dari Mitra', 'cicilan.tambah', 'uang'] : null,
                $pengguna->punyaPeran('Staf Akuntansi') ? ['Input Jurnal', 'Jurnal piutang, beban, pendapatan', 'jurnal.tambah', 'buku'] : null,
                $pengguna->punyaPeran('Staf Operasional') ? ['Tambah Kontrak', 'Kontrak baru dari proposal Diterima', 'kontrak.tambah', 'kontrak'] : null,
                ['Kartu Piutang', 'Saldo per mitra, filter wilayah', 'kartu-piutang', 'kartu'],
                $pengguna->punyaPeran('Staf Akuntansi', 'Manager') ? ['Neraca Saldo', 'Bahan penyusunan laporan keuangan', 'neraca-saldo', 'timbangan'] : null,
                ['Kolektibilitas', 'Kategori per mitra & wilayah', 'kolektibilitas', 'grafik'],
            ]));
        @endphp
        @foreach (array_slice($pintasan, 0, 4) as [$label, $ket, $rute, $ikon])
            <a href="{{ route($rute) }}" class="group flex items-center gap-4 rounded-3xl bg-navy-800 p-5 text-white shadow-sm transition hover:bg-navy-700">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 group-hover:bg-inti-600"><x-ikon :nama="$ikon" class="h-6 w-6" /></span>
                <span><span class="block font-semibold">{{ $label }}</span><span class="block text-xs text-navy-200">{{ $ket }}</span></span>
            </a>
        @endforeach
    </div>

    @if ($mgr)
        {{-- Kinerja program tahun berjalan (khusus Manager) --}}
        @php $maksBulan = max(1, $manager['per_bulan']->max()); @endphp
        <div class="mb-6 grid gap-6 xl:grid-cols-3">
            <div class="grid gap-4 sm:grid-cols-3 xl:col-span-3">
                <div class="rounded-3xl bg-kertas p-5 shadow-sm ring-1 ring-slate-200/70">
                    <p class="text-sm text-slate-500">Penyaluran s.d. hari ini ({{ $manager['tahun'] }})</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums text-navy-800">{{ Fungsi::rupiah($manager['disalurkan']) }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">Dana pinjaman yang sudah disalurkan</p>
                </div>
                <div class="rounded-3xl bg-kertas p-5 shadow-sm ring-1 ring-slate-200/70">
                    <p class="text-sm text-slate-500">Tingkat pengembalian (kolektibilitas)</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums text-navy-800">{{ number_format($manager['persen_kolektibilitas'], 2, ',', '.') }}%</p>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, $manager['persen_kolektibilitas']) }}%"></div></div>
                    <p class="mt-1.5 text-xs text-slate-500">Skor {{ $manager['skor_kolektibilitas'] }} dari 3</p>
                </div>
                <div class="rounded-3xl bg-kertas p-5 shadow-sm ring-1 ring-slate-200/70">
                    <p class="text-sm text-slate-500">Efektivitas penyaluran</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums text-navy-800">{{ number_format($manager['persen_efektivitas'], 2, ',', '.') }}%</p>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-navy-600" style="width: {{ min(100, $manager['persen_efektivitas']) }}%"></div></div>
                    <p class="mt-1.5 text-xs text-slate-500">Skor {{ $manager['skor_efektivitas'] }} dari 3</p>
                </div>
            </div>
            <x-kartu :judul="'Penerimaan angsuran '.$manager['tahun']" :keterangan="'Total '.Fungsi::rupiah($manager['penerimaan_tahun']).' · klik batang untuk rincian bulan'" class="xl:col-span-3">
                <div class="flex h-48 items-end gap-2">
                    @foreach ($manager['per_bulan'] as $b => $nilaiBulan)
                        <a href="{{ route('rekap-penerimaan', ['mode' => 'bulanan', 'tahun' => $manager['tahun'], 'bulan' => $b]) }}" class="group flex h-full flex-1 flex-col items-center justify-end gap-1" title="{{ Fungsi::tanggal(\Illuminate\Support\Carbon::create($manager['tahun'], $b, 1), 'F').': '.Fungsi::rupiah($nilaiBulan) }}">
                            <span class="hidden text-[10px] font-semibold tabular-nums text-navy-700 group-hover:block">{{ $nilaiBulan ? number_format($nilaiBulan / 100 / 1000000, 1, ',', '.').' jt' : '' }}</span>
                            <span @class(['w-full rounded-t-lg transition', 'bg-navy-700 group-hover:bg-[#00AEEF]' => $nilaiBulan, 'bg-slate-200' => ! $nilaiBulan]) style="height: {{ $nilaiBulan ? max(4, round($nilaiBulan / $maksBulan * 100)) : 2 }}%"></span>
                            <span class="text-[11px] text-slate-500">{{ Fungsi::tanggal(\Illuminate\Support\Carbon::create($manager['tahun'], $b, 1), 'M') }}</span>
                        </a>
                    @endforeach
                </div>
            </x-kartu>
        </div>
    @endif

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Uang masuk hari ini', Fungsi::rupiah($masukHariIni), $hariIni->count().' transaksi cicilan', 'emerald'],
            ['Uang masuk bulan ini', Fungsi::rupiah($masukBulanIni), 'Pokok '.Fungsi::rupiah($pokokBulanIni).' · Jasa '.Fungsi::rupiah($jasaBulanIni), 'navy'],
            ['Saldo piutang pokok', Fungsi::rupiah($totalSaldo), collect($perKolektibilitas)->sum('jumlah').' kontrak berjalan', 'navy'],
            ['Tunggakan', Fungsi::rupiah($totalTunggakan), $menunggak->count() > 0 ? 'Perlu penagihan' : 'Tidak ada tunggakan', 'inti'],
        ] as [$label, $nilai, $ket, $warna])
            <div class="rounded-3xl bg-kertas p-5 shadow-sm ring-1 ring-slate-200/70">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p @class(['mt-1 text-2xl font-bold tabular-nums', 'text-emerald-700' => $warna === 'emerald', 'text-navy-800' => $warna === 'navy', 'text-inti-700' => $warna === 'inti'])>{{ $nilai }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $ket }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <x-kartu judul="Cicilan masuk bulan ini" keterangan="Setiap cicilan langsung menjadi jurnal angsuran" class="xl:col-span-2" rapat>
            <x-slot:aksi>@if ($pengguna->punyaPeran('Staf Operasional', 'Staf Akuntansi'))<x-tombol :href="route('cicilan.tambah')" varian="sekunder" kecil ikon="tambah">Entry cicilan</x-tombol>@endif</x-slot:aksi>
            @if ($transaksiTerakhir->isEmpty())
                <p class="px-6 py-10 text-center text-sm text-slate-500">Belum ada cicilan bulan ini.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="tabel">
                        <thead><tr><th>Tanggal</th><th>No bukti</th><th>Mitra</th><th class="angka">Jumlah</th></tr></thead>
                        <tbody>
                            @foreach ($transaksiTerakhir as $j)
                                <tr>
                                    <td class="whitespace-nowrap">{{ Fungsi::tanggal($j->tanggal) }}</td>
                                    <td class="whitespace-nowrap font-mono text-xs">{{ $j->no_bukti }}</td>
                                    <td><a class="tautan" href="{{ route('kartu-piutang', ['kontrak' => $j->no_kontrak]) }}">{{ $j->no_kontrak }}</a> <span class="text-slate-500">{{ $j->kontrak?->nama_mitra }}</span></td>
                                    <td class="angka font-semibold">{{ Fungsi::angka($j->detail->sum(fn ($d) => Fungsi::sen($d->debet))) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-kartu>

        <x-kartu judul="Kolektibilitas" keterangan="Saldo pokok per kategori hari ini">
            <div class="flex h-3 overflow-hidden rounded-full bg-slate-100">
                @foreach ($perKolektibilitas as $kategori => $isi)
                    <div class="{{ $warnaKategori[$kategori] }}" style="width: {{ round($isi['saldo'] / $totalKategori * 100, 2) }}%"></div>
                @endforeach
            </div>
            <ul class="mt-4 space-y-2 text-sm">
                @foreach ($perKolektibilitas as $kategori => $isi)
                    <li class="flex items-center gap-2">
                        <span class="h-3 w-3 rounded-full {{ $warnaKategori[$kategori] }}"></span>
                        <a href="{{ $mgr ? route('laporan.kolektibilitas') : route('kolektibilitas', ['kolektibilitas' => $kategori]) }}" class="flex-1 hover:underline">{{ $kategori }} <span class="text-slate-400">({{ $isi['jumlah'] }})</span></a>
                        <span class="tabular-nums font-semibold">{{ Fungsi::angka($isi['saldo']) }}</span>
                    </li>
                @endforeach
            </ul>
        </x-kartu>

        <x-kartu judul="Per provinsi" keterangan="Saldo pokok dan tunggakan per wilayah" class="xl:col-span-2" rapat>
            <div class="overflow-x-auto">
                <table class="tabel">
                    <thead><tr><th>Provinsi</th><th class="angka">Kontrak</th><th class="angka">Saldo pokok</th><th class="angka">% Lancar</th><th class="angka">Tunggakan</th></tr></thead>
                    <tbody>
                        @forelse ($perProvinsi as $provinsi => $isi)
                            <tr>
                                <td><a class="tautan" href="{{ route($ruteKolektibilitas, ['provinsi' => $provinsi]) }}">{{ $provinsi }}</a></td>
                                <td class="angka">{{ $isi['jumlah'] }}</td>
                                <td class="angka">{{ Fungsi::angka($isi['saldo']) }}</td>
                                <td class="angka">{{ $isi['saldo'] > 0 ? number_format($isi['lancar'] / $isi['saldo'] * 100, 1, ',', '.') : '0' }}%</td>
                                <td class="angka text-inti-700">{{ Fungsi::angka($isi['tunggakan']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-slate-500">Belum ada piutang berjalan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-kartu>

        <x-kartu judul="Perlu ditagih" keterangan="Keterlambatan terlama" rapat>
            <ul class="divide-y divide-slate-100">
                @forelse ($menunggak as $b)
                    <li class="flex items-center gap-3 px-6 py-3">
                        <div class="min-w-0 flex-1">
                            <a class="tautan" href="{{ route('kartu-piutang', ['kontrak' => $b['kontrak']->no_kontrak]) }}">{{ $b['kontrak']->no_kontrak }} · {{ $b['kontrak']->nama_mitra }}</a>
                            <p class="truncate text-xs text-slate-500">{{ $b['kontrak']->kabupaten }} · telat {{ $b['posisi']['telat'] }} hari · {{ $b['kontrak']->no_telp }}</p>
                        </div>
                        <x-status :nilai="$b['posisi']['kolektibilitas']" />
                    </li>
                @empty
                    <li class="px-6 py-8 text-center text-sm text-slate-500">Tidak ada tunggakan.</li>
                @endforelse
            </ul>
        </x-kartu>

        @if ($tugas['total'] > 0)
            <x-kartu judul="Menunggu tindakan" class="xl:col-span-3">
                <div class="flex flex-wrap gap-3">
                    @if ($tugas['verifikasi'])<x-tombol :href="route('verifikasi')" varian="sekunder" ikon="centang">{{ $tugas['verifikasi'] }} konfirmasi pembayaran</x-tombol>@endif
                    @if ($tugas['kritik-saran'])<x-tombol :href="route('kritik-saran')" varian="sekunder" ikon="pesan">{{ $tugas['kritik-saran'] }} kritik & saran baru</x-tombol>@endif
                </div>
            </x-kartu>
        @endif
    </div>
</x-layouts.app>
