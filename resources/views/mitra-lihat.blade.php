@php
    use App\Support\Fungsi;
    $ops = auth()->user()->punyaPeran('Staf Operasional');
    $lokasi = trim(($m->kabupaten ?? '').', '.($m->provinsi ?? ''), ', ');
    $identitas = [
        ['ID Mitra (No. Kontrak)', $m->no_kontrak],
        ['Nama pemilik', $m->nama_mitra],
        ['Nama perusahaan / usaha', $m->nama_usaha ?: '–'],
        ['No. KTP', $m->no_ktp ?: '–'],
        ['No. telepon', $m->no_telp ?: '–'],
        ['Sektor usaha', $m->sektor ?: '–'],
        ['Status binaan', $m->proposal?->jenis ?: '–'],
        ['Mulai usaha', $m->mulai_usaha ? Fungsi::tanggal($m->mulai_usaha) : '–'],
        ['Lokasi', $lokasi ?: '–'],
        ['Alamat rumah', $m->alamat ?: '–'],
        ['Alamat usaha', $m->alamat_usaha ?: '–'],
    ];
    $pinjaman = [
        ['Tanggal kontrak', Fungsi::tanggal($m->tanggal_kontrak)],
        ['Tanggal realisasi', $realisasi ? Fungsi::tanggal($realisasi) : 'Belum disalurkan'],
        ['Mulai cicil', Fungsi::tanggal($m->mulai_cicil)],
        ['Tanggal jatuh tempo', Fungsi::tanggal($jatuhTempo)],
        ['Pinjaman pokok', Fungsi::rupiah($m->pinjaman)],
        ['Jasa', Fungsi::rupiah($m->jasa)],
        ['Besaran cicilan per bulan', Fungsi::rupiah($m->angsuran_bulanan)],
        ['Lama pinjaman', $m->lama_bulan.' bulan'],
        ['Status kontrak', $m->status],
        ['Kolektibilitas', $posisi['kolektibilitas']],
        ['Sisa piutang', Fungsi::rupiah($posisi['saldo_jumlah'])],
        ['Tunggakan', $posisi['tunggakan'] > 0 ? Fungsi::rupiah($posisi['tunggakan']).' ('.$posisi['telat'].' hari)' : 'Tidak ada'],
        ['Tanggal mutasi bermasalah', $bermasalah ? Fungsi::tanggal($bermasalah) : 'Tidak bermasalah'],
        ['Akun Portal Mitra', $m->pengguna ? ($m->pengguna->aktif ? 'Aktif' : 'Nonaktif') : 'Belum ada akun'],
    ];
@endphp
<x-layouts.app :judul="'Mitra Binaan '.$m->no_kontrak" :subjudul="$m->nama_mitra.' · '.($m->nama_usaha ?: 'Mitra Binaan')">
    <style>
        @media print {
            @page { size: A4; margin: 14mm 14mm 16mm; }
            .ml-cetak-kartu { box-shadow: none !important; border: 0 !important; }
            .ml-kolom { break-inside: avoid; }
        }
    </style>

    <div class="mb-6 flex flex-wrap items-center gap-3 print:hidden">
        <x-tombol :href="route('mitra')" varian="sekunder" ikon="kembali">Kembali ke daftar Mitra Binaan</x-tombol>
        <x-tombol type="button" ikon="cetak" onclick="window.print()">Cetak data mitra</x-tombol>
        @if ($ops)<x-tombol :href="route('mitra.edit', $m)" varian="sekunder">Ubah data mitra</x-tombol>@endif
        <x-tombol :href="route('kontrak.lihat', $m)" varian="sekunder">Detail kontrak</x-tombol>
        <x-tombol :href="route('kartu-piutang', ['kontrak' => $m->no_kontrak])" varian="sekunder">Kartu piutang</x-tombol>
    </div>

    <div class="ml-cetak-kartu overflow-hidden rounded-3xl bg-white shadow-sm" style="box-shadow: inset 0 0 0 1px #E2E8F0">
        <x-laporan.kop judul="Data Mitra Binaan" :periode="'Dicetak '.Fungsi::tanggal(now()).' · '.$m->no_kontrak" />

        <div class="grid gap-6 p-6 lg:grid-cols-2">
            <section class="ml-kolom">
                <p class="mb-3 border-b-2 border-navy-800 pb-1 text-sm font-bold uppercase tracking-wide text-navy-800">Identitas Mitra Binaan</p>
                <dl class="text-sm">
                    @foreach ($identitas as [$label, $isi])
                        <div class="flex gap-3 border-b border-slate-100 py-2">
                            <dt class="w-44 shrink-0 text-slate-500">{{ $label }}</dt>
                            <dd class="font-medium text-slate-800">{{ $isi }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
            <section class="ml-kolom">
                <p class="mb-3 border-b-2 border-navy-800 pb-1 text-sm font-bold uppercase tracking-wide text-navy-800">Pinjaman</p>
                <dl class="text-sm">
                    @foreach ($pinjaman as [$label, $isi])
                        <div class="flex gap-3 border-b border-slate-100 py-2">
                            <dt class="w-48 shrink-0 text-slate-500">{{ $label }}</dt>
                            <dd class="font-medium tabular-nums text-slate-800">{{ $isi }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        </div>

        <section class="ml-kolom px-6 pb-6">
            <p class="mb-3 border-b-2 border-navy-800 pb-1 text-sm font-bold uppercase tracking-wide text-navy-800">Jaminan</p>
            <table class="tabel">
                <thead><tr><th>Jenis</th><th>Tempat simpan</th><th>Alamat jaminan</th><th>Tanggal masuk</th><th>Tanggal pengambilan</th></tr></thead>
                <tbody>
                    @forelse ($m->jaminan as $j)
                        <tr>
                            <td>{{ $j->jenis }}</td>
                            <td>{{ $j->tempat_simpan ?: '–' }}</td>
                            <td>{{ $j->alamat_jaminan ?: '–' }}</td>
                            <td>{{ Fungsi::tanggal($j->tanggal_terima) }}</td>
                            <td>{{ $j->tanggal_kembali ? Fungsi::tanggal($j->tanggal_kembali) : 'Masih disimpan' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-slate-500">Belum ada jaminan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <p class="px-6 pb-6 text-xs text-slate-400">Dicetak dari SI TJSL oleh {{ auth()->user()->nama }} · {{ now()->format('d/m/Y H:i') }}</p>
    </div>
</x-layouts.app>
