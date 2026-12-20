@php
    use App\Support\Fungsi;
    $ops = auth()->user()->punyaPeran('Staf Operasional');
    $baris = fn ($label, $isi) => ['label' => $label, 'isi' => $isi];
    $warnaKol = ['Lancar' => '#047857', 'Kurang Lancar' => '#B45309', 'Diragukan' => '#C2410C', 'Macet' => '#BE123C', 'Lunas' => '#6D28D9', 'Belum Disalurkan' => '#64748B'];
@endphp
<x-layouts.app :judul="'Kontrak '.$k->no_kontrak" :subjudul="$k->nama_mitra.' · '.($k->nama_usaha ?: 'Mitra Binaan')">
    <div class="mb-6 flex flex-wrap items-center gap-3 print:hidden">
        <x-tombol :href="route('kontrak')" varian="sekunder" ikon="kembali">Kembali ke daftar kontrak</x-tombol>
        @if ($ops)<x-tombol :href="route('kontrak.edit', $k)" varian="sekunder">Ubah kontrak</x-tombol>@endif
        <x-tombol :href="route('kartu-piutang', ['kontrak' => $k->no_kontrak])" varian="sekunder">Kartu piutang</x-tombol>
        <x-tombol :href="route('mitra.lihat', $k)" varian="sekunder">Data Mitra Binaan</x-tombol>
    </div>

    {{-- Ringkasan angka --}}
    <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Pinjaman pokok', Fungsi::rupiah($k->pinjaman), 'Jasa '.Fungsi::rupiah($k->jasa)],
            ['Besaran cicilan per bulan', Fungsi::rupiah($k->angsuran_bulanan), $k->lama_bulan.' bulan · dihitung otomatis'],
            ['Sisa piutang', Fungsi::rupiah($posisi['saldo_jumlah']), 'Pokok '.Fungsi::rupiah($posisi['saldo_pokok']).' · jasa '.Fungsi::rupiah($posisi['saldo_jasa'])],
            ['Tunggakan', $posisi['tunggakan'] > 0 ? Fungsi::rupiah($posisi['tunggakan']) : 'Tidak ada', $posisi['telat'] > 0 ? 'Telat '.$posisi['telat'].' hari · '.$posisi['bulan_tunggak'].' angsuran' : 'Pembayaran sesuai jadwal'],
        ] as [$label, $nilai, $ket])
            <div class="rounded-2xl bg-white p-4 shadow-sm" style="box-shadow: inset 0 0 0 1px #E2E8F0">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p>
                <p class="mt-1 text-xl font-bold tabular-nums text-navy-800">{{ $nilai }}</p>
                <p class="text-xs text-slate-500">{{ $ket }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <x-kartu judul="Ketentuan kontrak">
            <dl class="grid text-sm sm:grid-cols-2" style="column-gap: 1.5rem; row-gap: .75rem">
                @foreach ([
                    $baris('Nomor kontrak', $k->no_kontrak),
                    $baris('Status kontrak', $k->status),
                    $baris('Tanggal kontrak', Fungsi::tanggal($k->tanggal_kontrak)),
                    $baris('Tanggal realisasi', $realisasi ? Fungsi::tanggal($realisasi).($k->tanggal_realisasi ? ' (diubah manual)' : ' (otomatis dari penyaluran)') : 'Belum disalurkan'),
                    $baris('Mulai cicil', Fungsi::tanggal($k->mulai_cicil)),
                    $baris('Tanggal jatuh tempo', Fungsi::tanggal($jatuhTempo).' (angsuran ke-'.$k->lama_bulan.')'),
                    $baris('Lama pinjaman', $k->lama_bulan.' bulan'),
                    $baris('Jasa', rtrim(rtrim(number_format((float) $k->persen_jasa, 2, ',', ''), '0'), ',').'% efektif per tahun'),
                    $baris('No. BRIVA', $k->no_briva ?: '–'),
                    $baris('Proposal', $k->proposal?->nomor ?: '–'),
                ] as $b)
                    <div><dt class="text-xs text-slate-500">{{ $b['label'] }}</dt><dd class="font-medium text-slate-800">{{ $b['isi'] }}</dd></div>
                @endforeach
            </dl>
        </x-kartu>

        <x-kartu judul="Kolektibilitas & mutasi bermasalah" keterangan="Dihitung otomatis dari pembayaran cicilan per {{ Fungsi::tanggal(now()) }}">
            <div class="flex flex-wrap items-center gap-3">
                <span class="rounded-full px-3 py-1.5 text-sm font-bold" style="color: {{ $warnaKol[$posisi['kolektibilitas']] ?? '#1B2A6B' }}; box-shadow: inset 0 0 0 1.5px currentColor">{{ $posisi['kolektibilitas'] }}</span>
                @if ($posisi['telat'] > 0)<span class="text-sm text-slate-600">Tunggakan tertua telat {{ $posisi['telat'] }} hari</span>@endif
            </div>
            <dl class="mt-5 grid text-sm sm:grid-cols-2" style="column-gap: 1.5rem; row-gap: .75rem">
                <div>
                    <dt class="text-xs text-slate-500">Tanggal mutasi bermasalah</dt>
                    <dd class="font-semibold" style="color: {{ $bermasalah ? '#BE123C' : '#047857' }}">{{ $bermasalah ? Fungsi::tanggal($bermasalah) : 'Tidak bermasalah' }}</dd>
                    <dd class="text-xs text-slate-500">Mulai Kurang Lancar (telat &gt; {{ config('tjsl.kolektibilitas.Lancar.sampai_hari') }} hari) sampai Macet</dd>
                </div>
                <div><dt class="text-xs text-slate-500">Sudah dibayar</dt><dd class="font-medium tabular-nums text-slate-800">{{ Fungsi::rupiah($posisi['angsuran_jumlah']) }}</dd></div>
                <div><dt class="text-xs text-slate-500">Penyaluran dana</dt><dd class="font-medium text-slate-800">{{ $k->penyaluran ? Fungsi::rupiah($k->penyaluran->jumlah).' · '.Fungsi::tanggal($k->penyaluran->tanggal) : 'Belum disalurkan' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Akun Portal Mitra</dt><dd class="font-medium text-slate-800">{{ $k->pengguna ? ($k->pengguna->aktif ? 'Aktif' : 'Nonaktif') : 'Belum ada akun' }}</dd></div>
            </dl>
        </x-kartu>
    </div>

    <x-kartu judul="Jaminan" class="mt-6" rapat>
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>Jenis</th><th>Tempat simpan</th><th>Alamat jaminan</th><th>Tanggal masuk</th><th>Tanggal pengambilan</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($k->jaminan as $j)
                        <tr>
                            <td class="font-medium">{{ $j->jenis }}</td>
                            <td>{{ $j->tempat_simpan ?: '–' }}</td>
                            <td>{{ $j->alamat_jaminan ?: '–' }}</td>
                            <td class="whitespace-nowrap">{{ Fungsi::tanggal($j->tanggal_terima) }}</td>
                            <td class="whitespace-nowrap">{{ Fungsi::tanggal($j->tanggal_kembali) }}</td>
                            <td><x-status :nilai="$j->tanggal_kembali ? 'Dikembalikan' : 'Disimpan'" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada jaminan. @if ($ops)<a href="{{ route('jaminan.tambah', ['kontrak' => $k->no_kontrak]) }}" class="tautan">Catat jaminan</a>@endif</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($ops && $k->jaminan->isNotEmpty())
            <div class="px-6 py-3"><a href="{{ route('jaminan.tambah', ['kontrak' => $k->no_kontrak]) }}" class="tautan text-sm">+ Tambah jaminan lain untuk kontrak ini</a></div>
        @endif
    </x-kartu>
</x-layouts.app>
