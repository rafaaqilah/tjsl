@props(['kartu', 'tanggal'])
{{-- Isi kartu piutang satu kontrak (dipakai panel Tim TJSL dan Portal Mitra), siap cetak --}}
@php
    use App\Support\Fungsi;
    [$k, $p] = [$kartu['kontrak'], $kartu['posisi']];
    $warnaStatus = ['Lunas' => 'Lunas', 'Sebagian' => 'Kurang Lancar', 'Tertunggak' => 'Macet', 'Jatuh tempo berikutnya' => 'Menunggu'];
@endphp
<section class="rounded-3xl bg-kertas shadow-sm ring-1 ring-slate-200/70 print:rounded-none print:shadow-none print:ring-0">
    <header class="flex flex-wrap items-center justify-between gap-4 border-b-2 border-navy-800 px-6 py-5">
        <div class="flex items-center gap-3">
            <x-logo class="ring-1 ring-slate-200" />
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Unit TJSL PT INTI (Persero)</p>
                <h2 class="text-lg font-bold text-navy-800">Kartu Piutang Mitra Binaan</h2>
            </div>
        </div>
        <div class="text-right text-sm">
            <p class="text-slate-500">Posisi per</p>
            <p class="font-semibold text-navy-800">{{ Fungsi::tanggal($tanggal, 'd F Y') }}</p>
        </div>
    </header>

    <div class="grid gap-6 px-6 py-5 lg:grid-cols-2">
        <dl class="grid grid-cols-[9rem_1fr] gap-y-1.5 text-sm">
            <dt class="text-slate-500">No. kontrak (NK)</dt><dd class="font-semibold">{{ $k->no_kontrak }}</dd>
            <dt class="text-slate-500">Nama</dt><dd class="font-semibold">{{ $k->nama_mitra }}</dd>
            <dt class="text-slate-500">Usaha / sektor</dt><dd>{{ $k->nama_usaha ?? '–' }} · {{ $k->sektor }}</dd>
            <dt class="text-slate-500">Lokasi</dt><dd>{{ $k->kabupaten }}, {{ $k->provinsi }}</dd>
            <dt class="text-slate-500">Alamat / telepon</dt><dd>{{ $k->alamat ?? '–' }} · {{ $k->no_telp ?? '–' }}</dd>
        </dl>
        <dl class="grid grid-cols-[9rem_1fr] gap-y-1.5 text-sm">
            <dt class="text-slate-500">Tgl kontrak / thn</dt><dd>{{ Fungsi::tanggal($k->tanggal_kontrak, 'd/m/Y') }} · {{ $k->tanggal_kontrak->year }}</dd>
            <dt class="text-slate-500">Mulai cicil</dt><dd>{{ Fungsi::tanggal($k->mulai_cicil, 'd/m/Y') }} · {{ $k->lama_bulan }} bulan s.d. {{ Fungsi::tanggal($kartu['jatuh_tempo_akhir'], 'd/m/Y') }}</dd>
            <dt class="text-slate-500">Jasa · angsuran</dt><dd>{{ rtrim(rtrim(number_format((float) $k->persen_jasa, 2, ',', ''), '0'), ',') }}%/thn · <span class="font-semibold">{{ Fungsi::rupiah($k->angsuran_bulanan) }}</span>/bulan</dd>
            <dt class="text-slate-500">Virtual Account</dt><dd class="font-mono">{{ $k->no_briva ?? '–' }}</dd>
            <dt class="text-slate-500">Kolektibilitas</dt><dd><x-status :nilai="$p['kolektibilitas']" />@if ($p['telat']) <span class="text-xs text-slate-500">telat {{ $p['telat'] }} hari</span>@endif</dd>
        </dl>
    </div>

    <div class="overflow-x-auto px-6 pb-5">
        <table class="tabel">
            <thead><tr><th></th><th class="angka">Pokok</th><th class="angka">Jasa</th><th class="angka">Jumlah</th></tr></thead>
            <tbody>
                <tr><td>Pinjaman</td><td class="angka">{{ Fungsi::angka($p['pinjaman_pokok']) }}</td><td class="angka">{{ Fungsi::angka($p['pinjaman_jasa']) }}</td><td class="angka">{{ Fungsi::angka($p['pinjaman_jumlah']) }}</td></tr>
                <tr><td>Angsuran</td><td class="angka">{{ Fungsi::angka($p['angsuran_pokok']) }}</td><td class="angka">{{ Fungsi::angka($p['angsuran_jasa']) }}</td><td class="angka">{{ Fungsi::angka($p['angsuran_jumlah']) }}</td></tr>
                <tr class="font-bold text-navy-800"><td>Saldo</td><td class="angka">{{ Fungsi::angka($p['saldo_pokok']) }}</td><td class="angka">{{ Fungsi::angka($p['saldo_jasa']) }}</td><td class="angka">{{ Fungsi::angka($p['saldo_jumlah']) }}</td></tr>
                <tr class="text-inti-700"><td>Tunggakan s.d. {{ Fungsi::tanggal($tanggal, 'd/m/Y') }} ({{ $p['bulan_tunggak'] }} angsuran)</td><td colspan="2"></td><td class="angka font-semibold">{{ Fungsi::angka($p['tunggakan']) }}</td></tr>
            </tbody>
        </table>
    </div>

    <div class="border-t border-slate-100 px-6 pt-5"><h3 class="font-semibold text-navy-800">Riwayat transaksi</h3></div>
    <div class="overflow-x-auto px-6 pb-5">
        <table class="tabel">
            <thead><tr><th>Tanggal</th><th>No bukti</th><th>Keterangan</th><th class="angka">Pinjaman</th><th class="angka">Bayar pokok</th><th class="angka">Bayar jasa</th><th class="angka">Jumlah bayar</th><th class="angka">Saldo pokok</th><th class="angka">Saldo jasa</th></tr></thead>
            <tbody>
                @if (Fungsi::sen($k->jasa_dibayar_awal) > 0)
                    <tr class="text-slate-500"><td colspan="5">Jasa dibayar sebelum sistem</td><td class="angka">{{ Fungsi::angka($k->jasa_dibayar_awal) }}</td><td colspan="3"></td></tr>
                @endif
                @forelse ($kartu['riwayat'] as $r)
                    <tr>
                        <td class="whitespace-nowrap">{{ Fungsi::tanggal($r['jurnal']->tanggal, 'd/m/Y') }}</td>
                        <td class="whitespace-nowrap font-mono text-xs">{{ $r['jurnal']->no_bukti }}</td>
                        <td class="text-xs text-slate-600">{{ $r['jurnal']->jenis }}@if ($r['rekening']) · {{ \App\Models\Akun::find($r['rekening'])?->nama }}@endif</td>
                        <td class="angka">{{ $r['tambah_pokok'] ? Fungsi::angka($r['tambah_pokok']) : '' }}</td>
                        <td class="angka">{{ $r['bayar_pokok'] ? Fungsi::angka($r['bayar_pokok']) : '' }}</td>
                        <td class="angka">{{ $r['bayar_jasa'] ? Fungsi::angka($r['bayar_jasa']) : '' }}</td>
                        <td class="angka font-semibold">{{ ($r['bayar_pokok'] + $r['bayar_jasa'] + $r['lebih']) ? Fungsi::angka($r['bayar_pokok'] + $r['bayar_jasa'] + $r['lebih']) : '' }}</td>
                        <td class="angka">{{ Fungsi::angka($r['saldo_pokok']) }}</td>
                        <td class="angka">{{ Fungsi::angka($r['saldo_jasa']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="py-6 text-center text-slate-500">Belum ada transaksi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="border-t border-slate-100 px-6 pt-5"><h3 class="font-semibold text-navy-800">Jadwal pembayaran</h3></div>
    <div class="overflow-x-auto px-6 pb-6">
        <table class="tabel tabel-rapat">
            <thead><tr><th>Ke</th><th>Jatuh tempo</th><th class="angka">Pokok</th><th class="angka">Jasa</th><th class="angka">Jumlah</th><th class="angka">Terbayar</th><th>Status</th></tr></thead>
            <tbody>
                @foreach ($kartu['jadwal'] as $a)
                    <tr>
                        <td>{{ $a['ke'] }}</td>
                        <td>{{ Fungsi::tanggal($a['jatuh_tempo'], 'd/m/Y') }}</td>
                        <td class="angka">{{ Fungsi::angka($a['pokok']) }}</td>
                        <td class="angka">{{ Fungsi::angka($a['jasa']) }}</td>
                        <td class="angka font-semibold">{{ Fungsi::angka($a['pokok'] + $a['jasa']) }}</td>
                        <td class="angka">{{ $a['terbayar'] ? Fungsi::angka($a['terbayar']) : '–' }}</td>
                        <td><x-status :nilai="$warnaStatus[$a['status']] ?? 'Lain'">{{ $a['status'] }}</x-status></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
