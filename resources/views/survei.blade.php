@php use App\Support\Fungsi; $ops = auth()->user()->punyaPeran('Staf Operasional'); @endphp
<x-layouts.app judul="Survei" subjudul="Hasil survei lapangan calon Mitra Binaan">
    @if (($halaman ?? 'daftar') === 'form')
        <div class="mb-6"><x-tombol :href="route('survei')" varian="sekunder" ikon="kembali">Kembali ke riwayat survei</x-tombol></div>
        <x-kartu judul="Entry hasil survei" class="mb-6">
            @if ($proposalMenunggu->isEmpty())
                <p class="text-sm text-slate-500">Tidak ada proposal yang menunggu survei.</p>
            @else
                <form method="POST" action="{{ route('survei.simpan') }}" class="grid gap-4 md:grid-cols-2 xl:grid-cols-4" x-data="{ kirim: false }" x-on:submit="kirim = true">
                    @csrf
                    <x-field name="id_proposal" label="Proposal" jenis="select" wajib class="md:col-span-2" :value="$pilihProposal"
                        :opsi="$proposalMenunggu->mapWithKeys(fn ($p) => [$p->id => $p->nomor.' · '.$p->nama.' · '.$p->kabupaten.' · '.Fungsi::rupiah($p->nilai_pengajuan)])->all()" />
                    <x-field name="tanggal" label="Tanggal survei" jenis="date" wajib :value="now()->toDateString()" />
                    <x-field name="petugas" label="Petugas" wajib :value="auth()->user()->nama" />
                    <x-field name="omzet_bulanan" label="Omzet per bulan" jenis="uang" />
                    <x-field name="rekomendasi" label="Rekomendasi" jenis="select" wajib :opsi="['Layak' => 'Layak', 'Tidak Layak' => 'Tidak Layak']" />
                    <x-field name="nilai_rekomendasi" label="Nilai direkomendasikan" jenis="uang" />
                    <x-field name="catatan" label="Catatan kondisi usaha" jenis="textarea" baris="2" class="md:col-span-2 xl:col-span-4" />
                    <div class="flex justify-end gap-3 md:col-span-2 xl:col-span-4"><x-tombol :href="route('survei')" varian="sekunder">Batal</x-tombol><x-tombol type="submit" ikon="centang" x-bind:disabled="kirim">Simpan hasil survei</x-tombol></div>
                </form>
            @endif
        </x-kartu>
    @else
    @if ($ops)<x-tombol :href="route('survei.tambah')" ikon="tambah" class="mb-6">Entry hasil survei</x-tombol>@endif

    <x-kartu rapat judul="Riwayat survei">
        <x-slot:aksi>
            <form method="GET" class="flex items-end gap-2"><x-field name="tahun" label="Tahun" jenis="number" :value="$tahun" class="w-28" /><x-tombol-filter /></form>
        </x-slot:aksi>
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>Tanggal</th><th>Proposal</th><th>Pemohon</th><th>Wilayah</th><th>Petugas</th><th class="angka">Omzet/bln</th><th class="angka">Rekomendasi</th><th>Hasil</th><th>Catatan</th></tr></thead>
                <tbody>
                    @forelse ($daftarSurvei as $s)
                        <tr>
                            <td class="whitespace-nowrap">{{ Fungsi::tanggal($s->tanggal) }}</td>
                            <td class="font-mono text-xs">{{ $s->proposal->nomor }}</td>
                            <td>{{ $s->proposal->nama }}</td>
                            <td>{{ $s->proposal->kabupaten }}</td>
                            <td>{{ $s->petugas }}</td>
                            <td class="angka">{{ $s->omzet_bulanan ? Fungsi::angka($s->omzet_bulanan) : '–' }}</td>
                            <td class="angka">{{ $s->nilai_rekomendasi ? Fungsi::angka($s->nilai_rekomendasi) : '–' }}</td>
                            <td><x-status :nilai="$s->rekomendasi" /></td>
                            <td class="max-w-64 text-xs text-slate-600">{{ $s->catatan }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="py-10 text-center text-slate-500">Belum ada survei.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4">{{ $daftarSurvei->links() }}</div>
    </x-kartu>
    @endif
</x-layouts.app>
