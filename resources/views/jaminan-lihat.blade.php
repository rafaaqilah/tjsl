@php
    use App\Support\Fungsi;
    $ops = auth()->user()->punyaPeran('Staf Operasional');
    $lain = $k->jaminan->where('id', '!=', $j->id);
@endphp
<x-layouts.app :judul="'Jaminan '.$j->jenis" :subjudul="$k->no_kontrak.' · '.$k->nama_mitra">
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <x-tombol :href="route('jaminan')" varian="sekunder" ikon="kembali">Kembali ke daftar jaminan</x-tombol>
        @if ($ops)
            <x-tombol :href="route('jaminan.edit', $j)" varian="sekunder">Ubah jaminan</x-tombol>
            <x-tombol :href="route('jaminan.tambah', ['kontrak' => $k->no_kontrak])" varian="sekunder" ikon="tambah">Jaminan lain</x-tombol>
        @endif
        <x-tombol :href="route('kontrak.lihat', $k)" varian="sekunder">Lihat kontrak</x-tombol>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <x-kartu judul="Data jaminan">
            <x-slot:aksi>
                @if ($j->tanggal_kembali)<x-status nilai="Dikembalikan">Diambil</x-status>@else<x-status nilai="Disimpan" />@endif
            </x-slot:aksi>
            <dl class="text-sm">
                @foreach ([
                    ['Jenis jaminan', $j->jenis], ['Tempat simpan', $j->tempat_simpan ?: '–'], ['Alamat jaminan', $j->alamat_jaminan ?: '–'],
                    ['Tanggal masuk', Fungsi::tanggal($j->tanggal_terima)], ['Tanggal pengambilan', $j->tanggal_kembali ? Fungsi::tanggal($j->tanggal_kembali) : 'Masih disimpan'],
                    ['Keterangan', $j->keterangan ?: '–'],
                ] as [$lbl, $isi])
                    <div class="flex justify-between gap-4 border-b border-slate-100 py-2"><dt class="text-slate-500">{{ $lbl }}</dt><dd class="text-right font-medium text-slate-800">{{ $isi }}</dd></div>
                @endforeach
            </dl>
        </x-kartu>

        <x-kartu judul="Kontrak">
            <dl class="text-sm">
                @foreach ([
                    ['No. kontrak', $k->no_kontrak], ['Nama mitra', $k->nama_mitra], ['Usaha', $k->nama_usaha ?: '–'],
                    ['Pinjaman', Fungsi::rupiah($k->pinjaman)], ['Tanggal kontrak', Fungsi::tanggal($k->tanggal_kontrak)], ['Status kontrak', $k->status],
                ] as [$lbl, $isi])
                    <div class="flex justify-between gap-4 border-b border-slate-100 py-2"><dt class="text-slate-500">{{ $lbl }}</dt><dd class="text-right font-medium text-slate-800">{{ $isi }}</dd></div>
                @endforeach
            </dl>
        </x-kartu>
    </div>

    @if ($lain->isNotEmpty())
        <x-kartu judul="Jaminan lain di kontrak ini" rapat class="mt-6">
            <div class="overflow-x-auto">
                <table class="tabel">
                    <thead><tr><th>Jenis jaminan</th><th>Tanggal masuk</th><th>Status</th><th class="aksi">Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($lain as $x)
                            <tr>
                                <td class="font-medium">{{ $x->jenis }}</td>
                                <td>{{ Fungsi::tanggal($x->tanggal_terima) }}</td>
                                <td>@if ($x->tanggal_kembali)<x-status nilai="Dikembalikan">Diambil</x-status>@else<x-status nilai="Disimpan" />@endif</td>
                                <td class="aksi"><a href="{{ route('jaminan.lihat', $x) }}" class="tautan text-xs">Lihat</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-kartu>
    @endif
</x-layouts.app>
