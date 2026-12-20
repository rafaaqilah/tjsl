@php
    use App\Support\Fungsi;
    use Illuminate\Support\Carbon;
    $k = $kontrak;
    $p = $posisi;
    $hariIni = Carbon::parse($tanggal);
    $warnaTeks = ['Lancar' => '#047857', 'Kurang Lancar' => '#B45309', 'Diragukan' => '#C2410C', 'Macet' => '#B91C1C', 'Lunas' => '#6D28D9', 'Belum Disalurkan' => '#475569'];
    $warnaK = $warnaTeks[$p['kolektibilitas']] ?? '#1B2A6B';
    $warnaStatus = ['Lunas' => '#6D28D9', 'Sebagian' => '#B45309', 'Tertunggak' => '#B91C1C', 'Jatuh tempo berikutnya' => '#1D4ED8'];

    $tertunggak = $jadwalBayar->filter(fn ($a) => $a['status'] !== 'Lunas' && $a['jatuh_tempo']->lt($hariIni));
    $tertua = $tertunggak->first();
    $berikutnya = $jadwalBayar->first(fn ($a) => $a['status'] !== 'Lunas' && $a['jatuh_tempo']->gte($hariIni));
    $telatTerlama = $jadwalBayar->max('telat_hari') ?? 0;
@endphp
<x-layouts.app :judul="'Kolektibilitas '.$k->no_kontrak" :subjudul="$k->nama_mitra.' · posisi per '.Fungsi::tanggal($tanggal, 'd F Y')">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3 print:hidden">
        <div class="flex flex-wrap gap-3">
            <x-tombol :href="route('kolektibilitas', ['tanggal' => $tanggal])" varian="sekunder" ikon="kembali">Kembali</x-tombol>
            <x-tombol :href="route('mitra.lihat', $k)" varian="sekunder">Data mitra</x-tombol>
            <x-tombol :href="route('kartu-piutang', ['kontrak' => $k->no_kontrak, 'tanggal' => $tanggal])" varian="sekunder">Kartu piutang</x-tombol>
        </div>
        <form method="GET" class="rp-filter">
            <x-field name="tanggal" label="Posisi per tanggal" jenis="date" :value="$tanggal" />
            <x-tombol-filter />
        </form>
    </div>

    {{-- Ringkasan posisi --}}
    <section class="mb-6 overflow-hidden rounded-2xl bg-white" style="box-shadow: inset 0 0 0 1px #E2E8F0">
        <div class="grid sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                ['Kolektibilitas', $p['kolektibilitas'], $p['telat'] > 0 ? 'Terlambat '.$p['telat'].' hari' : 'Tidak ada keterlambatan', $warnaK],
                ['Tunggakan', Fungsi::rupiah($p['tunggakan']), $tertunggak->count().' angsuran lewat jatuh tempo', $p['tunggakan'] > 0 ? '#B91C1C' : '#172B66'],
                ['Sisa piutang', Fungsi::rupiah($p['saldo_jumlah']), 'Pokok '.Fungsi::angka($p['saldo_pokok']).' · jasa '.Fungsi::angka($p['saldo_jasa']), '#172B66'],
                ['Pelunasan pokok', $persen_lunas.'%', $lunas_ke.' dari '.$k->lama_bulan.' angsuran lunas', '#172B66'],
            ] as $i => [$lbl, $nilai, $ket, $warna])
                <div class="px-5 py-4" style="{{ $i > 0 ? 'border-left: 1px solid #EEF2F6' : '' }}">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $lbl }}</p>
                    <p class="mt-1 text-xl font-bold tabular-nums" style="color: {{ $warna }}">{{ $nilai }}</p>
                    <p class="text-xs text-slate-500">{{ $ket }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <div class="mb-6 grid gap-6 xl:grid-cols-2">
        {{-- Mitra & kontrak --}}
        <x-kartu judul="Mitra dan kontrak">
            <dl class="text-sm">
                @foreach ([
                    ['No. kontrak', $k->no_kontrak], ['Nama pemilik', $k->nama_mitra], ['Usaha', $k->nama_usaha ?: '–'], ['Sektor', $k->sektor ?: '–'],
                    ['Lokasi', trim($k->kabupaten.', '.$k->provinsi, ', ')], ['Telepon', $k->no_telp ?: '–'],
                    ['Pinjaman pokok', Fungsi::rupiah($k->pinjaman)], ['Cicilan per bulan', Fungsi::rupiah($k->angsuran_bulanan)],
                    ['Masa angsuran', Fungsi::tanggal($k->mulai_cicil).' s.d. '.Fungsi::tanggal($jatuh_tempo_akhir)],
                ] as [$lbl, $isi])
                    <div class="flex justify-between gap-4 border-b border-slate-100 py-2"><dt class="text-slate-500">{{ $lbl }}</dt><dd class="text-right font-medium text-slate-800">{{ $isi }}</dd></div>
                @endforeach
            </dl>
        </x-kartu>

        {{-- Pembayaran: perilaku + kewajiban berikutnya --}}
        <x-kartu judul="Pembayaran">
            <dl class="text-sm">
                @foreach (array_filter([
                    ['Angsuran sudah jatuh tempo', $perilaku['jatuh_tempo'].' dari '.$k->lama_bulan, null],
                    ['Dibayar tepat waktu', $perilaku['tepat'].' angsuran', '#047857'],
                    ['Dibayar terlambat', $perilaku['telat'].' angsuran'.($perilaku['telat'] ? ' (paling lama '.$telatTerlama.' hari)' : ''), $perilaku['telat'] ? '#B45309' : null],
                    $perilaku['awal'] ? ['Lunas, tanggal bayar tidak tercatat', $perilaku['awal'].' angsuran', null] : null,
                    ['Belum dibayar (tertunggak)', $perilaku['tertunggak'].' angsuran', $perilaku['tertunggak'] ? '#B91C1C' : null],
                    ['Total sudah dibayar', Fungsi::rupiah($p['angsuran_jumlah']), null],
                    ['Pembayaran terakhir', $pembayaran->isNotEmpty() ? Fungsi::tanggal($pembayaran->last()['jurnal']->tanggal) : '–', null],
                    ['Tanggal mutasi bermasalah', $bermasalah ? Fungsi::tanggal($bermasalah) : 'Tidak bermasalah', $bermasalah ? '#B91C1C' : null],
                ]) as [$lbl, $isi, $warna])
                    <div class="flex justify-between gap-4 border-b border-slate-100 py-2"><dt class="text-slate-500">{{ $lbl }}</dt><dd class="text-right font-medium" style="color: {{ $warna ?? '#1E293B' }}">{{ $isi }}</dd></div>
                @endforeach
            </dl>

            <div class="mt-4 rounded-xl px-4 py-3 text-sm" style="background:#F4F6FA; box-shadow: inset 0 0 0 1px #E2E8F0">
                @if ($p['tunggakan'] > 0)
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Harus dibayar sekarang</p>
                    <p class="mt-1 text-lg font-bold tabular-nums" style="color:#B91C1C">{{ Fungsi::rupiah($p['tunggakan']) }}</p>
                    <p class="text-xs text-slate-600">Tunggakan {{ $tertunggak->count() }} angsuran, mulai angsuran ke-{{ $tertua['ke'] }} ({{ Fungsi::tanggal($tertua['jatuh_tempo']) }}).</p>
                    @if ($berikutnya)<p class="mt-1 text-xs text-slate-600">Angsuran berikutnya: ke-{{ $berikutnya['ke'] }}, {{ Fungsi::tanggal($berikutnya['jatuh_tempo']) }}, {{ Fungsi::rupiah($berikutnya['pokok'] + $berikutnya['jasa'] - $berikutnya['terbayar']) }}.</p>@endif
                @elseif ($berikutnya)
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Angsuran berikutnya</p>
                    <p class="mt-1 text-lg font-bold tabular-nums text-navy-800">{{ Fungsi::rupiah($berikutnya['pokok'] + $berikutnya['jasa'] - $berikutnya['terbayar']) }}</p>
                    <p class="text-xs text-slate-600">Angsuran ke-{{ $berikutnya['ke'] }}, jatuh tempo {{ Fungsi::tanggal($berikutnya['jatuh_tempo'], 'd F Y') }}.</p>
                @else
                    <p class="text-sm text-slate-600">{{ $p['lunas'] ? 'Pinjaman sudah lunas.' : 'Tidak ada angsuran yang perlu dibayar.' }}</p>
                @endif
            </div>
        </x-kartu>
    </div>

    {{-- Jadwal & pembayaran per angsuran --}}
    <x-kartu rapat judul="Jadwal angsuran dan pembayaran" class="mb-6">
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>Ke</th><th>Jatuh tempo</th><th class="angka">Jumlah</th><th class="angka">Terbayar</th><th>Tanggal lunas</th><th>Ketepatan</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($jadwalBayar as $a)
                        <tr>
                            <td>{{ $a['ke'] }}</td>
                            <td class="whitespace-nowrap">{{ Fungsi::tanggal($a['jatuh_tempo']) }}</td>
                            <td class="angka">{{ Fungsi::angka($a['pokok'] + $a['jasa']) }}</td>
                            <td class="angka">{{ $a['terbayar'] ? Fungsi::angka($a['terbayar']) : '–' }}</td>
                            <td class="whitespace-nowrap">{{ $a['dilunasi'] ? Fungsi::tanggal($a['dilunasi']) : ($a['lunas_awal'] ? 'Tidak tercatat' : '–') }}</td>
                            <td class="whitespace-nowrap">
                                @if ($a['dilunasi'])
                                    @if ($a['telat_hari'] > 0)<span style="color:#B45309">Terlambat {{ $a['telat_hari'] }} hari</span>@else<span style="color:#047857">Tepat waktu</span>@endif
                                @elseif ($a['telat_berjalan'])
                                    <span style="color:#B91C1C">Lewat {{ $a['telat_berjalan'] }} hari</span>
                                @else
                                    <span class="text-slate-400">–</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap font-medium" style="color: {{ $warnaStatus[$a['status']] ?? '#64748B' }}">{{ $a['status'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-kartu>

    {{-- Riwayat pembayaran cicilan --}}
    <x-kartu rapat judul="Riwayat pembayaran cicilan">
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>Tanggal</th><th>No. bukti</th><th class="angka">Pokok</th><th class="angka">Jasa</th><th class="angka">Lebih bayar</th><th class="angka">Jumlah</th><th class="angka">Sisa pokok</th></tr></thead>
                <tbody>
                    @forelse ($pembayaran as $r)
                        <tr>
                            <td class="whitespace-nowrap">{{ Fungsi::tanggal($r['jurnal']->tanggal) }}</td>
                            <td class="font-mono text-xs">{{ $r['jurnal']->no_bukti }}</td>
                            <td class="angka">{{ Fungsi::angka($r['bayar_pokok']) }}</td>
                            <td class="angka">{{ Fungsi::angka($r['bayar_jasa']) }}</td>
                            <td class="angka">{{ $r['lebih'] ? Fungsi::angka($r['lebih']) : '–' }}</td>
                            <td class="angka font-semibold">{{ Fungsi::angka($r['bayar_pokok'] + $r['bayar_jasa'] + $r['lebih']) }}</td>
                            <td class="angka">{{ Fungsi::angka($r['saldo_pokok']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-slate-500">Belum ada pembayaran cicilan yang tercatat.</td></tr>
                    @endforelse
                </tbody>
                @if ($pembayaran->isNotEmpty())
                    <tfoot><tr class="font-semibold"><td colspan="2" class="px-3 py-2.5">Jumlah</td>
                        <td class="angka px-3">{{ Fungsi::angka($pembayaran->sum('bayar_pokok')) }}</td>
                        <td class="angka px-3">{{ Fungsi::angka($pembayaran->sum('bayar_jasa')) }}</td>
                        <td class="angka px-3">{{ Fungsi::angka($pembayaran->sum('lebih')) }}</td>
                        <td class="angka px-3">{{ Fungsi::angka($pembayaran->sum(fn ($r) => $r['bayar_pokok'] + $r['bayar_jasa'] + $r['lebih'])) }}</td>
                        <td></td></tr></tfoot>
                @endif
            </table>
        </div>
    </x-kartu>
</x-layouts.app>
