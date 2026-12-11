@php
    use App\Support\Fungsi;
    $ops = auth()->user()->punyaPeran('Staf Operasional');
@endphp
<x-layouts.app judul="Proposal" subjudul="Proposal permohonan pinjaman calon Mitra Binaan">
    <div>
        @if (($halaman ?? 'daftar') === 'form')
            <div class="mb-6"><x-tombol :href="route('proposal')" varian="sekunder" ikon="kembali">Kembali ke daftar proposal</x-tombol></div>
            <x-kartu judul="Entry proposal" class="mb-6">
                <form method="POST" action="{{ route('proposal.simpan') }}" class="grid gap-4 md:grid-cols-2 xl:grid-cols-4" x-data="{ kirim: false }" x-on:submit="kirim = true">
                    @csrf
                    <x-field name="tanggal" label="Tanggal terima" jenis="date" wajib :value="now()->toDateString()" />
                    <x-field name="nama" label="Nama pemohon" wajib />
                    <x-field name="nama_usaha" label="Nama usaha" />
                    <x-field name="jenis" label="Jenis" jenis="select" wajib :kosong="false" :opsi="['Baru' => 'Baru', 'Lanjutan' => 'Lanjutan']" />
                    <x-pilih-wilayah />
                    <x-field name="sektor" label="Sektor" jenis="select" wajib :opsi="array_combine(config('tjsl.sektor'), config('tjsl.sektor'))" />
                    <x-field name="nilai_pengajuan" label="Nilai pengajuan" jenis="uang" wajib />
                    <x-field name="no_telp" label="No. telepon" />
                    <x-field name="no_ktp" label="No. KTP" inputmode="numeric" />
                    <x-field name="alamat" label="Alamat" class="md:col-span-2" />
                    <div class="flex items-end justify-end gap-3 md:col-span-2 xl:col-span-4">
                        <x-tombol :href="route('proposal')" varian="sekunder">Batal</x-tombol>
                        <x-tombol type="submit" ikon="centang" x-bind:disabled="kirim">Simpan proposal</x-tombol>
                    </div>
                </form>
            </x-kartu>
        @else
        @if ($ops)<x-tombol :href="route('proposal.tambah')" ikon="tambah" class="mb-6">Entry proposal</x-tombol>@endif

        <x-kartu rapat>
            <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-slate-100 px-6 py-4">
                <x-field name="cari" label="Cari" :value="$filter['cari'] ?? null" placeholder="Nomor atau nama" class="w-56" />
                <x-field name="status" label="Status" jenis="select" kosong="Semua" :value="$filter['status'] ?? null" :opsi="array_combine(\App\Http\Controllers\ProposalController::STATUS, \App\Http\Controllers\ProposalController::STATUS)" class="w-44" />
                <x-field name="tahun" label="Tahun" jenis="number" :value="$filter['tahun'] ?? null" class="w-28" />
                <x-tombol-filter />
            </form>
            <div class="overflow-x-auto">
                <table class="tabel">
                    <thead><tr><th>Nomor</th><th>Tanggal</th><th>Pemohon</th><th>Wilayah</th><th>Sektor</th><th>Jenis</th><th class="angka">Pengajuan</th><th>Survei</th><th>Status</th><th>Tindakan</th></tr></thead>
                    <tbody>
                        @forelse ($daftarProposal as $p)
                            <tr>
                                <td class="whitespace-nowrap font-mono text-xs font-semibold">{{ $p->nomor }}</td>
                                <td class="whitespace-nowrap">{{ Fungsi::tanggal($p->tanggal) }}</td>
                                <td>{{ $p->nama }}<p class="text-xs text-slate-500">{{ $p->nama_usaha }}</p></td>
                                <td>{{ $p->kabupaten }}<p class="text-xs text-slate-500">{{ $p->provinsi }}</p></td>
                                <td>{{ $p->sektor }}</td>
                                <td>{{ $p->jenis }}</td>
                                <td class="angka">{{ Fungsi::angka($p->nilai_pengajuan) }}</td>
                                <td>{{ $p->survei_count ? $p->survei_count.'x' : '–' }}</td>
                                <td><x-status :nilai="$p->status" />@if ($p->catatan_kelayakan)<p class="mt-1 max-w-48 text-xs text-slate-500">{{ $p->catatan_kelayakan }}</p>@endif</td>
                                <td class="whitespace-nowrap">
                                    @if ($ops && in_array($p->status, ['Diajukan', 'Disurvei'], true))
                                        <a href="{{ route('survei.tambah', ['proposal' => $p->id]) }}" class="tautan text-xs">Catat survei</a>
                                    @endif
                                    @if ($ops && $p->status === 'Layak')
                                        <a href="{{ route('mitra.tambah', ['proposal' => $p->id]) }}" class="tautan text-xs">Buat kontrak</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="py-10 text-center text-slate-500">Belum ada proposal.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4">{{ $daftarProposal->links() }}</div>
        </x-kartu>
        @endif
    </div>
</x-layouts.app>
