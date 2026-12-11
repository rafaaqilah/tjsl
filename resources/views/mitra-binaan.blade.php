@php
    use App\Support\Fungsi;
    $bolehEntry = auth()->user()->punyaPeran('Staf Operasional');
    $halaman = $halaman ?? 'daftar';
@endphp
<x-layouts.app judul="Mitra Binaan" subjudul="Data induk Mitra Binaan · satu baris per nomor kontrak">
    <div>
        @if ($halaman === 'form')
            <div class="mb-6"><x-tombol :href="route('mitra')" varian="sekunder" ikon="kembali">Kembali ke daftar Mitra Binaan</x-tombol></div>
        @endif
        @if ($bolehEntry && $halaman === 'daftar')
            <div class="mb-6 flex flex-wrap items-center gap-3">
                <x-tombol :href="route('mitra.tambah')" ikon="tambah">Entry Mitra Binaan</x-tombol>
                @if ($proposalLayak->isNotEmpty())
                    <span class="text-sm text-slate-500">Proposal layak belum dikontrakkan:</span>
                    @foreach ($proposalLayak as $p)
                        <a href="{{ route('mitra.tambah', ['proposal' => $p->id]) }}" class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200 hover:bg-emerald-100">{{ $p->nomor }} · {{ $p->nama }}</a>
                    @endforeach
                @endif
            </div>
        @endif

        @if ($bolehEntry && $halaman === 'form' && ! $ubah)
            {{-- Form entry Mitra Binaan + ketentuan pinjaman --}}
            <x-kartu judul="Entry Mitra Binaan" keterangan="Isi data mitra dan ketentuan pinjaman. Jasa dan angsuran per bulan dihitung otomatis." class="mb-6">
                <form method="POST" action="{{ route('mitra.simpan') }}" data-judul="Simpan Mitra Binaan?" data-konfirmasi="Nomor kontrak tidak bisa diubah setelah disimpan. Pastikan data mitra dan ketentuan pinjaman sudah benar." x-data="{ kirim: false, pinjaman: {{ Js::from(old('pinjaman', $dariProposal?->nilai_pengajuan ? Fungsi::angka($dariProposal->nilai_pengajuan) : '')) }}, persen: {{ Js::from(old('persen_jasa', '6')) }}, lama: {{ Js::from(old('lama_bulan', '24')) }} }" x-on:submit="kirim = true">
                    @csrf
                    <input type="hidden" name="id_proposal" value="{{ old('id_proposal', $dariProposal?->id) }}">
                    @if ($dariProposal)
                        <p class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Data diambil dari proposal {{ $dariProposal->nomor }}.</p>
                    @endif
                    <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-navy-700">Data Mitra Binaan</p>
                    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                        <x-field name="no_kontrak" label="Nomor kontrak" wajib hint="Wajib, menjadi kunci data dan username login mitra" />
                        <x-field name="nama_mitra" label="Nama pemilik" wajib :value="$dariProposal?->nama" />
                        <x-field name="nama_usaha" label="Nama usaha" :value="$dariProposal?->nama_usaha" />
                        <x-field name="sektor" label="Sektor" jenis="select" wajib :value="$dariProposal?->sektor" :opsi="array_combine(config('tjsl.sektor'), config('tjsl.sektor'))" />
                        <x-pilih-wilayah :provinsi="$dariProposal?->provinsi" :kabupaten="$dariProposal?->kabupaten" />
                        <x-field name="no_telp" label="No. telepon / WhatsApp" :value="$dariProposal?->no_telp" />
                        <x-field name="no_ktp" label="No. KTP" :value="$dariProposal?->no_ktp" inputmode="numeric" />
                        <x-field name="alamat" label="Alamat" :value="$dariProposal?->alamat" class="md:col-span-2 xl:col-span-4" />
                    </div>
                    <p class="mb-3 mt-6 text-xs font-semibold uppercase tracking-wide text-navy-700">Ketentuan pinjaman</p>
                    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                        <x-field name="tanggal_kontrak" label="Tanggal kontrak" jenis="date" wajib :value="now()->toDateString()" />
                        <x-field name="mulai_cicil" label="Mulai cicil" jenis="date" wajib :value="now()->addMonth()->toDateString()" />
                        <div>
                            <label for="f-pinjaman" class="mb-1.5 block text-sm font-medium text-slate-700">Pinjaman pokok <span class="text-inti-600">*</span></label>
                            <input id="f-pinjaman" name="pinjaman" x-model="pinjaman" inputmode="decimal" required class="block min-h-11 w-full rounded-xl border-0 px-3.5 text-right text-sm tabular-nums shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-navy-600">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="f-persen" class="mb-1.5 block text-sm font-medium text-slate-700">Jasa %/thn</label>
                                <input id="f-persen" name="persen_jasa" x-model="persen" type="number" step="0.01" min="0" max="100" required class="block min-h-11 w-full rounded-xl border-0 px-3 text-sm shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-navy-600">
                            </div>
                            <div>
                                <label for="f-lama" class="mb-1.5 block text-sm font-medium text-slate-700">Lama (bln)</label>
                                <input id="f-lama" name="lama_bulan" x-model="lama" type="number" min="1" max="120" required class="block min-h-11 w-full rounded-xl border-0 px-3 text-sm shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-navy-600">
                            </div>
                        </div>
                        <x-field name="no_briva" label="No. BRIVA" />
                        <div class="rounded-xl bg-slate-50 p-3 text-sm md:col-span-1 xl:col-span-3">
                            <p class="text-slate-500">Perkiraan:
                                jasa <strong class="tabular-nums text-navy-800" x-text="rupiah(Math.round(keAngka(pinjaman) * persen / 100 * lama / 12))"></strong>,
                                angsuran per bulan <strong class="tabular-nums text-navy-800" x-text="rupiah(Math.floor(keAngka(pinjaman) / Math.max(1, lama)) + Math.floor(keAngka(pinjaman) * persen / 100 * lama / 12 / Math.max(1, lama)))"></strong>
                            </p>
                        </div>
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <x-tombol :href="route('mitra')" varian="sekunder">Batal</x-tombol>
                        <x-tombol type="submit" ikon="centang" x-bind:disabled="kirim">Simpan Mitra Binaan</x-tombol>
                    </div>
                </form>
            </x-kartu>
        @endif

        @if ($ubah && $bolehEntry && $halaman === 'form')
            <x-kartu :judul="'Ubah data mitra '.$ubah->no_kontrak" keterangan="Ketentuan pinjaman diubah di menu Kontrak" class="mb-6">
                <form method="POST" action="{{ route('mitra.ubah', $ubah) }}" class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    @csrf @method('PUT')
                    <x-field name="nama_mitra" label="Nama pemilik" wajib :value="$ubah->nama_mitra" />
                    <x-field name="nama_usaha" label="Nama usaha" :value="$ubah->nama_usaha" />
                    <x-field name="sektor" label="Sektor" jenis="select" wajib :value="$ubah->sektor" :opsi="array_combine(config('tjsl.sektor'), config('tjsl.sektor'))" />
                    <x-field name="no_telp" label="No. telepon / WhatsApp" :value="$ubah->no_telp" />
                    <x-pilih-wilayah :provinsi="$ubah->provinsi" :kabupaten="$ubah->kabupaten" />
                    <x-field name="no_ktp" label="No. KTP" :value="$ubah->no_ktp" />
                    <x-field name="alamat" label="Alamat" :value="$ubah->alamat" />
                    <div class="flex justify-end gap-3 md:col-span-2 xl:col-span-4">
                        <x-tombol :href="route('mitra')" varian="sekunder">Batal</x-tombol>
                        <x-tombol type="submit" ikon="centang">Simpan perubahan</x-tombol>
                    </div>
                </form>
            </x-kartu>
        @endif

        @if ($halaman === 'daftar')
        <x-kartu rapat>
            <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-slate-100 px-6 py-4">
                <x-field name="cari" label="Cari" :value="$filter['cari'] ?? null" placeholder="No kontrak, nama, usaha" class="w-full sm:w-64" />
                <x-pilih-wilayah :provinsi="$filter['provinsi'] ?? null" :kabupaten="$filter['kabupaten'] ?? null" :wajib="false" kosong="Semua" />
                <x-field name="sektor" label="Sektor" jenis="select" kosong="Semua" :value="$filter['sektor'] ?? null" :opsi="array_combine(config('tjsl.sektor'), config('tjsl.sektor'))" class="w-40" />
                <x-tombol-filter />
            </form>
            <div class="overflow-x-auto">
                <table class="tabel">
                    <thead><tr><th>NK</th><th>Nama / usaha</th><th>Wilayah</th><th>Sektor</th><th>Telepon</th><th>Thn</th><th class="angka">Pinjaman</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($daftarMitra as $m)
                            <tr>
                                <td class="whitespace-nowrap font-semibold">{{ $m->no_kontrak }}</td>
                                <td>{{ $m->nama_mitra }}<p class="text-xs text-slate-500">{{ $m->nama_usaha }}</p></td>
                                <td>{{ $m->kabupaten }}<p class="text-xs text-slate-500">{{ $m->provinsi }}</p></td>
                                <td>{{ $m->sektor }}</td>
                                <td class="whitespace-nowrap">{{ $m->no_telp ?? '–' }}</td>
                                <td>{{ $m->tanggal_kontrak->year }}</td>
                                <td class="angka">{{ Fungsi::angka($m->pinjaman) }}</td>
                                <td><x-status :nilai="$m->status" /></td>
                                <td class="whitespace-nowrap text-right">
                                    <a href="{{ route('kartu-piutang', ['kontrak' => $m->no_kontrak]) }}" class="tautan text-xs">Kartu</a>
                                    @if ($bolehEntry)<a href="{{ route('mitra.edit', $m) }}" class="tautan ml-3 text-xs">Ubah</a>@endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="py-10 text-center text-slate-500">Belum ada Mitra Binaan yang cocok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4">{{ $daftarMitra->links() }}</div>
        </x-kartu>
        @endif
    </div>
</x-layouts.app>
