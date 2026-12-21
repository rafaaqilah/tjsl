@php
    use App\Support\Fungsi;
    $ttd = config('tjsl.penandatangan');
    $bulanUmur = intdiv((int) $surat->telat, 30);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Tagih {{ $surat->nomor_surat }}</title>
    <style>
        @page { margin: 18mm 20mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5pt; color: #0f172a; line-height: 1.5; }
        .kop { width: 100%; border-bottom: 3px double #172B66; padding-bottom: 8px; }
        .kop td { vertical-align: middle; }
        .kop .nama { font-size: 13pt; font-weight: bold; color: #172B66; }
        .kop .unit { font-weight: bold; }
        .kop .alamat { font-size: 8.5pt; color: #475569; }
        .meta { width: 100%; margin-top: 16px; }
        .meta td { vertical-align: top; padding: 1px 0; }
        .rincian { width: 100%; border-collapse: collapse; margin: 8px 0; }
        .rincian td { border: 1px solid #94a3b8; padding: 5px 8px; }
        .rincian .angka { text-align: right; white-space: nowrap; }
        .rincian .total td { font-weight: bold; background: #f1f5f9; }
        .ttd { width: 240px; margin-left: auto; margin-top: 28px; text-align: center; }
        .catatan { margin-top: 28px; font-size: 8pt; color: #64748b; }
        p { margin: 0 0 8px; text-align: justify; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            @if ($logo)<td style="width: 64px"><img src="{{ $logo }}" alt="PT INTI" style="width: 56px"></td>@endif
            <td>
                <div class="nama">PT INDUSTRI TELEKOMUNIKASI INDONESIA (PERSERO)</div>
                <div class="unit">Unit Tanggung Jawab Sosial dan Lingkungan (TJSL)</div>
                <div class="alamat">{{ config('tjsl.kontak.alamat') }}</div>
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td style="width: 60%">
                <table>
                    <tr><td style="width: 70px">Nomor</td><td>: {{ $surat->nomor_surat }}</td></tr>
                    <tr><td>Lampiran</td><td>: –</td></tr>
                    <tr><td>Perihal</td><td>: <strong>Surat Tagihan Angsuran{{ $surat->surat_ke > 1 ? ' ke-'.$surat->surat_ke : '' }}</strong></td></tr>
                </table>
            </td>
            <td style="text-align: right">Bandung, {{ Fungsi::tanggal($surat->tanggal, 'd F Y') }}</td>
        </tr>
    </table>

    <div style="margin-top: 16px">
        <div>Kepada Yth.</div>
        <div><strong>Sdr/i. {{ $kontrak->nama_mitra }}</strong></div>
        @if ($kontrak->nama_usaha)<div>{{ $kontrak->nama_usaha }}</div>@endif
        <div>{{ $kontrak->alamat_usaha ?: $kontrak->alamat }}</div>
        <div>{{ $kontrak->kabupaten }}, {{ $kontrak->provinsi }}</div>
    </div>

    <div style="margin-top: 16px">
        <p>Dengan hormat,</p>
        <p>Berdasarkan catatan kami, pinjaman Program Pendanaan Usaha Mikro dan Kecil (PUMK) atas nama Saudara/i dengan nomor kontrak
            <strong>{{ $kontrak->no_kontrak }}</strong> per tanggal {{ Fungsi::tanggal($surat->tanggal, 'd F Y') }} memiliki tunggakan angsuran dengan rincian sebagai berikut:</p>
        <table class="rincian">
            <tr><td>Pinjaman pokok + jasa</td><td class="angka">{{ Fungsi::rupiah($posisi['pinjaman_jumlah']) }}</td></tr>
            <tr><td>Angsuran per bulan</td><td class="angka">{{ Fungsi::rupiah($kontrak->angsuran_bulanan) }}</td></tr>
            <tr><td>Kewajiban s.d. tanggal surat</td><td class="angka">{{ Fungsi::rupiah($posisi['kewajiban']) }}</td></tr>
            <tr><td>Jumlah cicilan yang sudah dibayar</td><td class="angka">{{ Fungsi::rupiah($posisi['angsuran_jumlah']) }}</td></tr>
            <tr><td>Angsuran tertunggak</td><td class="angka">{{ $posisi['bulan_tunggak'] }} angsuran · terlambat {{ $bulanUmur }} bulan ({{ $surat->telat }} hari)</td></tr>
            <tr><td>Sisa pinjaman (pokok + jasa)</td><td class="angka">{{ Fungsi::rupiah($posisi['saldo_jumlah']) }}</td></tr>
            <tr class="total"><td>Tunggakan yang harus dibayar</td><td class="angka">{{ Fungsi::rupiah($surat->tunggakan) }}</td></tr>
        </table>
        <p>Sehubungan dengan hal tersebut, kami mohon Saudara/i segera melunasi tunggakan di atas melalui Virtual Account BRI (BRIVA) TJSL PT INTI
            nomor <strong>{{ $kontrak->no_briva ?: '[ISI: nomor BRIVA]' }}</strong>, lalu mengirim konfirmasi pembayaran melalui Portal Mitra Binaan atau menghubungi Unit TJSL.</p>
        <p>Apabila Saudara/i telah melakukan pembayaran, mohon abaikan surat ini. Atas perhatian dan kerja samanya kami ucapkan terima kasih.</p>
    </div>

    <div class="ttd">
        <div>{{ $ttd['jabatan'] }}</div>
        <div style="height: 64px"></div>
        <div style="font-weight: bold; text-decoration: underline">{{ $ttd['nama'] }}</div>
        <div>NIP. {{ $ttd['nip'] }}</div>
    </div>

    <div class="catatan">Kolektibilitas saat surat diterbitkan: {{ $surat->kolektibilitas }}. Surat dibuat oleh SI TJSL.</div>
</body>
</html>
