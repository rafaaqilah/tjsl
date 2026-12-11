@php use App\Support\Fungsi; $ops = auth()->user()->punyaPeran('Staf Operasional'); @endphp
<x-layouts.app judul="Jaminan" subjudul="Dokumen jaminan per kontrak · dikembalikan setelah pinjaman lunas">
    @if (($halaman ?? 'daftar') === 'form')
        <div class="mb-6"><x-tombol :href="route('jaminan')" varian="sekunder" ikon="kembali">Kembali ke daftar jaminan</x-tombol></div>
        <x-kartu judul="Entry jaminan" class="mb-6">
            <form method="POST" action="{{ route('jaminan.simpan') }}" class="grid gap-4 md:grid-cols-2 xl:grid-cols-4" x-data="{ kirim: false }" x-on:submit="kirim = true">
                @csrf
                <x-field name="no_kontrak" label="Kontrak" jenis="select" wajib :opsi="$pilihanKontrak->mapWithKeys(fn ($k) => [$k->no_kontrak => $k->no_kontrak.' · '.$k->nama_mitra])->all()" />
                <x-field name="jenis" label="Jenis jaminan" wajib list="daftar-jenis-jaminan" placeholder="BPKB, sertifikat, ..." />
                <datalist id="daftar-jenis-jaminan"><option value="BPKB Motor"><option value="BPKB Mobil"><option value="Sertifikat Tanah"><option value="Akta Jual Beli"><option value="Girik"></datalist>
                <x-field name="nomor_dokumen" label="Nomor dokumen" />
                <x-field name="atas_nama" label="Atas nama" />
                <x-field name="nilai_taksiran" label="Nilai taksiran" jenis="uang" />
                <x-field name="tanggal_terima" label="Tanggal terima" jenis="date" wajib :value="now()->toDateString()" />
                <x-field name="keterangan" label="Keterangan" class="md:col-span-2" />
                <div class="flex justify-end gap-3 md:col-span-2 xl:col-span-4"><x-tombol :href="route('jaminan')" varian="sekunder">Batal</x-tombol><x-tombol type="submit" ikon="centang" x-bind:disabled="kirim">Simpan jaminan</x-tombol></div>
            </form>
        </x-kartu>
    @else
    @if ($ops)<x-tombol :href="route('jaminan.tambah')" ikon="tambah" class="mb-6">Entry jaminan</x-tombol>@endif

    <x-kartu rapat>
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-slate-100 px-6 py-4">
            <x-field name="cari" label="Cari kontrak / nama" :value="$filter['cari'] ?? null" class="w-60" />
            <x-field name="status" label="Status" jenis="select" kosong="Semua" :value="$filter['status'] ?? null" :opsi="['Disimpan' => 'Disimpan', 'Dikembalikan' => 'Dikembalikan']" class="w-40" />
            <x-tombol-filter />
        </form>
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>Kontrak</th><th>Jenis</th><th>No. dokumen</th><th>Atas nama</th><th class="angka">Taksiran</th><th>Diterima</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($daftarJaminan as $j)
                        <tr>
                            <td><span class="font-semibold">{{ $j->no_kontrak }}</span><p class="text-xs text-slate-500">{{ $j->kontrak->nama_mitra }}</p></td>
                            <td>{{ $j->jenis }}</td>
                            <td class="font-mono text-xs">{{ $j->nomor_dokumen ?? '–' }}</td>
                            <td>{{ $j->atas_nama ?? '–' }}</td>
                            <td class="angka">{{ $j->nilai_taksiran ? Fungsi::angka($j->nilai_taksiran) : '–' }}</td>
                            <td class="whitespace-nowrap">{{ Fungsi::tanggal($j->tanggal_terima) }}</td>
                            <td>@if ($j->tanggal_kembali)<x-status nilai="Dikembalikan">Dikembalikan {{ Fungsi::tanggal($j->tanggal_kembali) }}</x-status>@else<x-status nilai="Disimpan" />@endif</td>
                            <td>
                                @if ($ops && ! $j->tanggal_kembali)
                                    <form method="POST" action="{{ route('jaminan.kembali', $j) }}" class="flex items-center gap-2">@csrf @method('PUT')
                                        <input type="date" name="tanggal_kembali" value="{{ now()->toDateString() }}" class="min-h-9 rounded-lg border-0 px-2 text-xs ring-1 ring-slate-300">
                                        <x-tombol type="submit" varian="sekunder" kecil>Kembalikan</x-tombol>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-10 text-center text-slate-500">Belum ada jaminan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4">{{ $daftarJaminan->links() }}</div>
    </x-kartu>
    @endif
</x-layouts.app>
