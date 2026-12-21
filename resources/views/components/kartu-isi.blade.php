@props(['kartu', 'tanggal'])
{{--
    Isi kartu piutang satu kontrak, mengikuti format kartu piutang resmi PT INTI
    ("KARTU PIUTANG MITRA BINAAN": identitas, ANGSURAN PINJAMAN, JUMLAH CICILAN, SALDO AKHIR, tanda tangan).
    Dipakai panel Tim TJSL dan Portal Mitra. Siap cetak (A4). Gaya ditulis di <style> (awalan kp-).
    Semua angka dari Fungsi::kartuPiutang() (rumus tidak diubah).
--}}
@php
    use App\Support\Fungsi;
    [$k, $p] = [$kartu['kontrak'], $kartu['posisi']];
    $akunBank = \App\Models\Akun::query()->pluck('nama', 'kode');
    $warnaStatus = ['Lunas' => 'Lunas', 'Sebagian' => 'Kurang Lancar', 'Tertunggak' => 'Macet', 'Jatuh tempo berikutnya' => 'Menunggu'];

    // Saldo awal sebelum transaksi tercatat = pinjaman pokok + jasa (dikurangi jasa yang dibayar sebelum sistem)
    $jasaAwal = Fungsi::sen($k->jasa_dibayar_awal);

    // Baris ANGSURAN PINJAMAN dari riwayat jurnal kontrak (sama dengan perhitungan saldo kartu piutang)
    $baris = $kartu['riwayat']->values()->map(function ($r) use ($akunBank) {
        $j = $r['jurnal'];
        $bank = $r['rekening'] ? \Illuminate\Support\Str::of($akunBank[$r['rekening']] ?? '')->replace('Bank ', '')->toString() : null;
        $keterangan = match (true) {
            $r['tambah_pokok'] > 0 => 'Pinjaman pokok + jasa',
            $j->jenis === 'Angsuran' && $j->bayar === 'Pembalik' => 'Pembalik koreksi (membatalkan '.($j->dikoreksi?->no_bukti ?? 'cicilan lama').')',
            $j->jenis === 'Angsuran' && $j->bayar === 'Koreksi' => 'Koreksi angsuran tgl '.Fungsi::tanggal($j->tanggal, 'd/m/Y').($bank ? ' · '.$bank : ''),
            $j->jenis === 'Angsuran' => 'Angsuran pokok dan jasa tgl '.Fungsi::tanggal($j->tanggal, 'd/m/Y').($bank ? ' · '.$bank : ''),
            default => $j->jenis.($j->keterangan ? ' · '.$j->keterangan : ''),
        };

        return [
            'tanggal' => $j->tanggal,
            'no_bukti' => $j->no_bukti,
            'keterangan' => $keterangan,
            'penyaluran' => $r['tambah_pokok'] > 0,
            'pokok' => $r['bayar_pokok'],
            'jasa' => $r['bayar_jasa'],
            'jumlah' => $r['bayar_pokok'] + $r['bayar_jasa'],
            'lebih' => $r['lebih'],
            'saldo' => $r['saldo_pokok'] + $r['saldo_jasa'],
        ];
    });
    $angsuran = $baris->reject(fn ($b) => $b['penyaluran']);
    $jumlahPokok = $angsuran->sum('pokok') + 0;
    $jumlahJasa = $angsuran->sum('jasa') + $jasaAwal;
    $jumlahLebih = $angsuran->sum('lebih');

    $jaminan = $k->jaminan->map(fn ($j) => trim($j->jenis.' '.($j->nomor_dokumen ? 'No. '.$j->nomor_dokumen : '').($j->atas_nama ? ' a.n. '.$j->atas_nama : '')))->filter()->join('; ');
    $statusBinaan = $k->proposal?->jenis;
    $angka = fn (int $sen) => Fungsi::angka($sen);
    $pengguna = auth()->user();
@endphp
<style>
    .kp-kartu { border-radius: 22px; background: #fff; box-shadow: 0 10px 30px -18px rgba(27, 42, 107, .28); color: #14215A; }
    .kp-kepala { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; padding: 24px 28px 18px; }
    .kp-merek { display: flex; align-items: center; gap: 16px; }
    .kp-merek img { height: 40px; width: auto; }
    .kp-judul { font-size: 20px; font-weight: 800; letter-spacing: .01em; color: #14215A; }
    .kp-per { margin-top: 2px; font-size: 13px; font-weight: 600; color: #64748B; }
    .kp-status { display: flex; flex-direction: column; align-items: flex-end; gap: 6px; font-size: 12.5px; color: #64748B; }

    .kp-identitas { display: grid; gap: 4px 40px; grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr); margin: 0 28px; padding: 18px 20px; border-radius: 16px; background: #F7FAFE; }
    .kp-identitas dl { display: grid; grid-template-columns: 9.5rem 12px minmax(0, 1fr); row-gap: 7px; align-content: start; font-size: 13.5px; }
    .kp-identitas dt { font-size: 12px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: #64748B; padding-top: 1px; }
    .kp-identitas .kp-titik { color: #94A3B8; }
    .kp-identitas dd { font-weight: 600; color: #14215A; }
    .kp-identitas dd.kp-kanan { text-align: right; font-variant-numeric: tabular-nums; }
    .kp-tebal { font-weight: 800 !important; }

    .kp-bagian { margin: 22px 28px 0; display: flex; align-items: center; gap: 12px; }
    .kp-bagian::before, .kp-bagian::after { content: ''; height: 1px; flex: 1; background: #E2E8F0; }
    .kp-bagian span { font-size: 13px; font-weight: 800; letter-spacing: .14em; color: #1F4AA0; }

    .kp-tabel-bungkus { margin: 12px 28px 0; overflow-x: auto; border-radius: 14px; border: 1px solid #E2E8F0; }
    .kp-tabel { width: 100%; min-width: 720px; border-collapse: collapse; font-size: 13.5px; }
    .kp-tabel thead th { background: #1B2A6B; padding: 11px 12px; text-align: left; font-size: 11.5px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #fff; white-space: nowrap; }
    .kp-tabel td { padding: 10px 12px; border-top: 1px solid #EEF2F7; color: #334155; vertical-align: top; }
    .kp-tabel tbody tr:nth-child(even) td { background: #FAFCFE; }
    .kp-tabel .kp-n { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .kp-tabel .kp-no { width: 44px; text-align: center; color: #94A3B8; font-variant-numeric: tabular-nums; }
    /* Saldo diberi sorotan abu-abu seperti kartu piutang resmi perusahaan */
    .kp-tabel td.kp-saldo { font-weight: 800; color: #14215A; }
    .kp-tabel td.kp-saldo span { display: block; border-radius: 6px; background: #E2E6EC; padding: 3px 8px; }
    .kp-tabel .kp-awal td { background: #F1F5FB !important; font-weight: 600; }
    .kp-tabel tfoot td { padding: 11px 12px; font-weight: 800; color: #14215A; border-top: 2px solid #1B2A6B; background: #F7FAFE; }
    .kp-tabel tfoot tr + tr td { border-top: 1px solid #E2E8F0; background: #EEF3FB; }
    .kp-ket-kecil { display: block; font-size: 11.5px; color: #94A3B8; }

    .kp-catatan { margin: 12px 28px 0; display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; border-radius: 12px; padding: 10px 14px; font-size: 13px; }

    .kp-ttd { margin: 30px 28px 0; display: grid; grid-template-columns: 1fr 1fr; gap: 24px; text-align: center; font-size: 13.5px; }
    .kp-ttd .kp-garis { margin: 64px auto 0; font-size: 13px; color: #64748B; letter-spacing: .02em; }
    .kp-cetak { margin: 20px 28px 0; font-size: 12px; color: #64748B; }

    .kp-jadwal { margin: 26px 28px 0; }

    @media (max-width: 1023px) {
        .kp-identitas { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 639px) {
        .kp-kepala { padding: 18px 16px 14px; }
        .kp-identitas, .kp-bagian, .kp-tabel-bungkus, .kp-catatan, .kp-ttd, .kp-cetak, .kp-jadwal { margin-left: 14px; margin-right: 14px; }
        .kp-identitas dl { grid-template-columns: 8rem 10px minmax(0, 1fr); }
        .kp-judul { font-size: 17px; }
    }
    @media print {
        .kp-kartu { box-shadow: none; border-radius: 0; }
        .kp-kepala, .kp-identitas, .kp-bagian, .kp-tabel-bungkus, .kp-catatan, .kp-ttd, .kp-cetak { margin-left: 0; margin-right: 0; padding-left: 0; padding-right: 0; }
        .kp-identitas { padding: 10px 12px; grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr) !important; gap: 4px 24px; }
        .kp-identitas dl { grid-template-columns: 8.2rem 10px minmax(0, 1fr) !important; font-size: 11.5px; row-gap: 4px; }
        .kp-identitas dt { font-size: 10px; }
        .kp-kepala { padding-top: 0; }
        .kp-ttd { break-inside: avoid; }
        .kp-tabel { min-width: 0; font-size: 10.5px; }
        .kp-tabel thead th, .kp-tabel td.kp-saldo span, .kp-tabel tbody tr:nth-child(even) td { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .kp-tabel tr { break-inside: avoid; }
        .kp-tabel tfoot { display: table-row-group; } /* jumlah hanya sekali, di akhir tabel */
        .kp-tabel td, .kp-tabel thead th { padding: 6px 7px; }
        .kp-tabel td:nth-child(3) { width: 42%; }
        .kp-ket-kecil { font-size: 9.5px; }
        .kp-hanya-layar { display: none !important; }
    }
    @media screen { .kp-hanya-cetak { display: none; } }
</style>

<section class="kp-kartu">
    {{-- ===== KEPALA ===== --}}
    <header class="kp-kepala">
        <div class="kp-merek">
            <img src="{{ asset('img/logo-inti.png') }}" alt="PT INTI (Persero)">
            <div>
                <h2 class="kp-judul">KARTU PIUTANG MITRA BINAAN</h2>
                <p class="kp-per">Data per {{ Fungsi::tanggal($tanggal, 'd F Y') }} · Unit TJSL PT INTI (Persero)</p>
            </div>
        </div>
        <div class="kp-status">
            <span>Kolektibilitas</span>
            <x-status :nilai="$p['kolektibilitas']" />
            @if ($p['telat'])<span>telat {{ $p['telat'] }} hari</span>@endif
        </div>
    </header>

    {{-- ===== IDENTITAS (susunan sama dengan kartu piutang resmi) ===== --}}
    <div class="kp-identitas">
        <dl>
            <dt>No. ID</dt><span class="kp-titik">:</span><dd class="kp-tebal">{{ $k->no_kontrak }}</dd>
            <dt>Nama Perusahaan</dt><span class="kp-titik">:</span><dd class="kp-tebal">{{ $k->nama_usaha ?: '-' }}</dd>
            <dt>Nama Pemilik</dt><span class="kp-titik">:</span><dd class="kp-tebal">{{ $k->nama_mitra ?: '-' }}</dd>
            <dt>Alamat</dt><span class="kp-titik">:</span><dd>{{ $k->alamat ?: '-' }}@if ($k->kabupaten)<span class="kp-ket-kecil">{{ $k->kabupaten }}, {{ $k->provinsi }}</span>@endif</dd>
            <dt>Status Binaan</dt><span class="kp-titik">:</span><dd>{{ $statusBinaan ?: '-' }}</dd>
            <dt>Telephone</dt><span class="kp-titik">:</span><dd>{{ $k->no_telp ?: '-' }}</dd>
            <dt>Sektor</dt><span class="kp-titik">:</span><dd>{{ $k->sektor ?: '-' }}</dd>
            <dt>Jaminan</dt><span class="kp-titik">:</span><dd>{{ $jaminan ?: '-' }}</dd>
            <dt>Catatan</dt><span class="kp-titik">:</span><dd>{{ $k->catatan ?: '-' }}</dd>
        </dl>
        <dl>
            <dt>Mulai Cicil</dt><span class="kp-titik">:</span><dd class="kp-kanan">{{ $k->mulai_cicil ? Fungsi::tanggal($k->mulai_cicil, 'd M Y') : '-' }}</dd>
            <dt>Jatuh Tempo</dt><span class="kp-titik">:</span><dd class="kp-kanan">{{ $kartu['jatuh_tempo_akhir'] ? Fungsi::tanggal($kartu['jatuh_tempo_akhir'], 'd M Y') : '-' }}</dd>
            <dt>Lama Pinjaman</dt><span class="kp-titik">:</span><dd class="kp-kanan">{{ $k->lama_bulan ? $k->lama_bulan.' bulan' : '-' }}</dd>
            <dt>Cicilan / Bulan</dt><span class="kp-titik">:</span><dd class="kp-kanan kp-tebal">{{ $angka(Fungsi::sen($k->angsuran_bulanan)) }}</dd>
            <dt>Dana Binaan</dt><span class="kp-titik">:</span><dd class="kp-kanan">{{ $angka($p['pinjaman_pokok']) }}</dd>
            <dt>Jasa Binaan</dt><span class="kp-titik">:</span><dd class="kp-kanan">{{ $angka($p['pinjaman_jasa']) }}</dd>
            <dt>Jumlah Binaan</dt><span class="kp-titik">:</span><dd class="kp-kanan kp-tebal">{{ $angka($p['pinjaman_jumlah']) }}</dd>
            <dt>Virtual Account</dt><span class="kp-titik">:</span><dd class="kp-kanan" style="letter-spacing:.03em">{{ $k->no_briva ?: '-' }}</dd>
        </dl>
    </div>

    {{-- ===== ANGSURAN PINJAMAN ===== --}}
    <div class="kp-bagian"><span>ANGSURAN PINJAMAN</span></div>
    <div class="kp-tabel-bungkus">
        <table class="kp-tabel">
            <thead>
                <tr>
                    <th class="kp-no" style="color:#fff">No</th>
                    <th>Tanggal</th>
                    <th>Keterangan</th>
                    <th class="kp-n">Pokok</th>
                    <th class="kp-n">Jasa</th>
                    <th class="kp-n">Jumlah</th>
                    <th class="kp-n">Saldo</th>
                </tr>
            </thead>
            <tbody>
                @php $no = 0; @endphp
                @if ($jasaAwal > 0)
                    <tr class="kp-awal">
                        <td class="kp-no">{{ ++$no }}</td>
                        <td style="white-space:nowrap">–</td>
                        <td>Jasa dibayar sebelum sistem</td>
                        <td class="kp-n">0</td>
                        <td class="kp-n">{{ $angka($jasaAwal) }}</td>
                        <td class="kp-n">{{ $angka($jasaAwal) }}</td>
                        <td class="kp-n kp-saldo"><span>–</span></td>
                    </tr>
                @endif
                @forelse ($baris as $b)
                    <tr @class(['kp-awal' => $b['penyaluran']])>
                        <td class="kp-no">{{ ++$no }}</td>
                        <td style="white-space:nowrap">{{ Fungsi::tanggal($b['tanggal'], 'd/m/Y') }}</td>
                        <td>
                            {{ $b['keterangan'] }}
                            <span class="kp-ket-kecil">{{ $b['no_bukti'] }}@if ($b['lebih']) · lebih bayar {{ $angka($b['lebih']) }}@endif</span>
                        </td>
                        <td class="kp-n">{{ $angka($b['pokok']) }}</td>
                        <td class="kp-n">{{ $angka($b['jasa']) }}</td>
                        <td class="kp-n" style="font-weight:700">{{ $angka($b['jumlah']) }}</td>
                        <td class="kp-n kp-saldo"><span>{{ $angka($b['saldo']) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="padding: 22px; text-align: center; color: #94A3B8">Belum ada transaksi.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td></td><td></td>
                    <td>JUMLAH CICILAN @if ($jumlahLebih)<span class="kp-ket-kecil" style="display:inline; font-weight:600">(lebih bayar {{ $angka($jumlahLebih) }})</span>@endif</td>
                    <td class="kp-n">{{ $angka($jumlahPokok) }}</td>
                    <td class="kp-n">{{ $angka($jumlahJasa) }}</td>
                    <td class="kp-n">{{ $angka($jumlahPokok + $jumlahJasa) }}</td>
                    <td class="kp-n kp-saldo"><span>{{ $angka($p['saldo_jumlah']) }}</span></td>
                </tr>
                <tr>
                    <td></td><td></td>
                    <td>SALDO AKHIR</td>
                    <td class="kp-n">{{ $angka($p['saldo_pokok']) }}</td>
                    <td class="kp-n">{{ $angka($p['saldo_jasa']) }}</td>
                    <td class="kp-n">{{ $angka($p['saldo_jumlah']) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    @if ($p['tunggakan'] > 0)
        <div class="kp-catatan" style="background:#FEF2F2; color:#B91C1C">
            <span><strong>Tunggakan</strong> s.d. {{ Fungsi::tanggal($tanggal, 'd/m/Y') }} · {{ $p['bulan_tunggak'] }} angsuran</span>
            <strong style="font-variant-numeric: tabular-nums">{{ Fungsi::rupiah($p['tunggakan']) }}</strong>
        </div>
    @elseif ($p['lunas'])
        <div class="kp-catatan" style="background:#ECFDF5; color:#047857"><strong>Pinjaman sudah lunas.</strong></div>
    @endif

    {{-- ===== JADWAL ANGSURAN (tampil di layar saja; cetakan mengikuti template perusahaan) ===== --}}
    <div class="kp-hanya-layar">
    <div class="kp-bagian"><span>JADWAL ANGSURAN</span></div>
    <div class="kp-tabel-bungkus">
            <table class="kp-tabel">
                <thead><tr><th class="kp-no" style="color:#fff">Ke</th><th>Jatuh tempo</th><th class="kp-n">Pokok</th><th class="kp-n">Jasa</th><th class="kp-n">Jumlah</th><th class="kp-n">Terbayar</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($kartu['jadwal'] as $a)
                        <tr>
                            <td class="kp-no">{{ $a['ke'] }}</td>
                            <td>{{ Fungsi::tanggal($a['jatuh_tempo'], 'd/m/Y') }}</td>
                            <td class="kp-n">{{ $angka($a['pokok']) }}</td>
                            <td class="kp-n">{{ $angka($a['jasa']) }}</td>
                            <td class="kp-n" style="font-weight:700">{{ $angka($a['pokok'] + $a['jasa']) }}</td>
                            <td class="kp-n">{{ $a['terbayar'] ? $angka($a['terbayar']) : '–' }}</td>
                            <td><x-status :nilai="$warnaStatus[$a['status']] ?? 'Lain'">{{ $a['status'] }}</x-status></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
    </div>
    </div>

    {{-- ===== TANDA TANGAN (format resmi) ===== --}}
    <div class="kp-ttd">
        <div><p style="font-weight:700">Diketahui Oleh :</p><p style="color:#64748B">Kedua</p><p class="kp-garis">(………………………………)</p></div>
        <div><p style="font-weight:700">Disiapkan Oleh :</p><p style="color:#64748B">Kesatu</p><p class="kp-garis">(………………………………)</p></div>
    </div>
    <p class="kp-cetak">Dicetak oleh : {{ $pengguna?->nama ?? '-' }} · Tanggal : {{ Fungsi::tanggal(now(), 'd/m/Y H:i') }}</p>

    <div style="height: 26px"></div>
</section>
