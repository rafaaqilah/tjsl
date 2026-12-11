@php use App\Support\Fungsi; $ops = auth()->user()->punyaPeran('Staf Operasional'); @endphp
<x-layouts.app judul="Kontrak" subjudul="Ketentuan pinjaman, penyaluran, jaminan, dan akun login Mitra Binaan">
    @if (($halaman ?? 'daftar') === 'form' && $ubah && $ops)
        <div class="mb-6"><x-tombol :href="route('kontrak')" varian="sekunder" ikon="kembali">Kembali ke daftar kontrak</x-tombol></div>
        @php $sudahDisalurkan = in_array($ubah->no_kontrak, $disalurkan, true) || \App\Support\Fungsi::posisi($ubah, now()->toDateString())['disalurkan']; @endphp
        <x-kartu :judul="'Ubah kontrak '.$ubah->no_kontrak.' · '.$ubah->nama_mitra" :keterangan="$sudahDisalurkan ? 'Dana sudah disalurkan: nilai pinjaman dikunci. Mulai cicil dan lama dapat diubah untuk restrukturisasi.' : 'Jasa dan angsuran per bulan dihitung ulang otomatis.'" class="mb-6">
            <form method="POST" action="{{ route('kontrak.ubah', $ubah) }}" class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                @csrf @method('PUT')
                <x-field name="tanggal_kontrak" label="Tanggal kontrak" jenis="date" wajib :value="$ubah->tanggal_kontrak->toDateString()" />
                <x-field name="mulai_cicil" label="Mulai cicil" jenis="date" wajib :value="$ubah->mulai_cicil->toDateString()" />
                <x-field name="pinjaman" label="Pinjaman pokok" jenis="uang" wajib :value="$ubah->pinjaman" :readonly="$sudahDisalurkan" />
                <x-field name="persen_jasa" label="Jasa % per tahun" jenis="number" step="0.01" wajib :value="$ubah->persen_jasa" />
                <x-field name="lama_bulan" label="Lama (bulan)" jenis="number" wajib :value="$ubah->lama_bulan" />
                <x-field name="jasa_dibayar_awal" label="Jasa dibayar sebelum sistem" jenis="uang" :value="$ubah->jasa_dibayar_awal" hint="Untuk kontrak lama hasil migrasi" />
                <x-field name="no_briva" label="No. BRIVA" :value="$ubah->no_briva" />
                <x-field name="status" label="Status" jenis="select" wajib :kosong="false" :value="$ubah->status" :opsi="array_combine(\App\Http\Controllers\KontrakController::STATUS, \App\Http\Controllers\KontrakController::STATUS)" />
                <x-field name="catatan" label="Catatan" jenis="textarea" baris="2" :value="$ubah->catatan" class="md:col-span-2 xl:col-span-4" />
                <div class="flex justify-end gap-3 md:col-span-2 xl:col-span-4">
                    <x-tombol :href="route('kontrak')" varian="sekunder">Batal</x-tombol>
                    <x-tombol type="submit" ikon="centang">Simpan kontrak</x-tombol>
                </div>
            </form>
        </x-kartu>
    @else

    <x-kartu rapat>
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-slate-100 px-6 py-4">
            <x-field name="cari" label="Cari" :value="$filter['cari'] ?? null" placeholder="No kontrak atau nama" class="w-60" />
            <x-field name="status" label="Status" jenis="select" kosong="Semua" :value="$filter['status'] ?? null" :opsi="array_combine(\App\Http\Controllers\KontrakController::STATUS, \App\Http\Controllers\KontrakController::STATUS)" class="w-40" />
            <x-field name="tahun" label="Tahun kontrak" jenis="number" :value="$filter['tahun'] ?? null" class="w-32" />
            <x-tombol-filter />
            <span class="ml-auto self-center text-sm text-slate-500">Mitra baru ditambahkan di menu <a href="{{ route('mitra') }}" class="tautan">Mitra Binaan</a></span>
        </form>
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>NK</th><th>Mitra</th><th>Tgl kontrak</th><th>Mulai cicil</th><th class="angka">Pinjaman</th><th class="angka">Jasa</th><th class="angka">Lama</th><th class="angka">Angsuran/bln</th><th>BRIVA</th><th>Penyaluran</th><th>Jaminan</th><th>Akun mitra</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($daftarKontrak as $k)
                        <tr>
                            <td class="font-semibold">{{ $k->no_kontrak }}</td>
                            <td>{{ $k->nama_mitra }}<p class="text-xs text-slate-500">{{ $k->kabupaten }}</p></td>
                            <td class="whitespace-nowrap">{{ Fungsi::tanggal($k->tanggal_kontrak) }}</td>
                            <td class="whitespace-nowrap">{{ Fungsi::tanggal($k->mulai_cicil) }}</td>
                            <td class="angka">{{ Fungsi::angka($k->pinjaman) }}</td>
                            <td class="angka">{{ Fungsi::angka($k->jasa) }}<p class="text-xs text-slate-500">{{ rtrim(rtrim(number_format((float) $k->persen_jasa, 2, ',', ''), '0'), ',') }}%/thn</p></td>
                            <td class="angka">{{ $k->lama_bulan }} bln</td>
                            <td class="angka font-semibold">{{ Fungsi::angka($k->angsuran_bulanan) }}</td>
                            <td class="font-mono text-xs">{{ $k->no_briva ?? '–' }}</td>
                            <td>@if (in_array($k->no_kontrak, $disalurkan, true))<x-status nilai="Diterima">Sudah</x-status>@else<x-status nilai="Menunggu">Belum</x-status>@endif</td>
                            <td>@if ($k->jaminan_count)<x-status nilai="Disimpan">{{ $k->jaminan_count }} dokumen</x-status>@else<span class="text-xs text-slate-400">–</span>@endif</td>
                            <td class="whitespace-nowrap">
                                @if ($k->pengguna)
                                    <x-status :nilai="$k->pengguna->aktif ? 'Aktif' : 'Nonaktif'" />
                                @else
                                    <a href="{{ route('akun-mitra', ['cari' => $k->no_kontrak]) }}" class="tautan text-xs">Belum · buat</a>
                                @endif
                            </td>
                            <td><x-status :nilai="$k->status" /></td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ route('kartu-piutang', ['kontrak' => $k->no_kontrak]) }}" class="tautan text-xs">Kartu</a>
                                @if ($ops)<a href="{{ route('kontrak.edit', $k) }}" class="tautan ml-3 text-xs">Ubah</a>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="14" class="py-10 text-center text-slate-500">Belum ada kontrak.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4">{{ $daftarKontrak->links() }}</div>
    </x-kartu>
    @endif
</x-layouts.app>
