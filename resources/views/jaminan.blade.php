@php use App\Support\Fungsi; $ops = auth()->user()->punyaPeran('Staf Operasional'); @endphp
<x-layouts.app judul="Jaminan" subjudul="Jaminan per kontrak · satu kontrak bisa lebih dari satu jaminan · diambil setelah pinjaman lunas">
    @if (($halaman ?? 'daftar') === 'form')
        @php $ubah = $ubah ?? null; @endphp
        <div class="mb-6"><x-tombol :href="route('jaminan')" varian="sekunder" ikon="kembali">Kembali ke daftar jaminan</x-tombol></div>
        <x-wizard :action="$ubah ? route('jaminan.ubah', $ubah) : route('jaminan.simpan')" :judul="$ubah ? 'Ubah jaminan kontrak '.$ubah->no_kontrak : 'Entry jaminan'"
                  :langkah="['Kontrak & jaminan', 'Tanggal & keterangan']" :batal="route('jaminan')" :simpan="$ubah ? 'Simpan perubahan' : 'Simpan jaminan'"
                  :kolom="[1 => ['no_kontrak', 'jenis', 'tempat_simpan', 'alamat_jaminan'], 2 => ['tanggal_terima', 'tanggal_kembali', 'keterangan']]">
            <div x-ref="l1" x-show="langkah === 1">
                <div class="rp-grid">
                    @if ($ubah)
                        <div class="rp-penuh">
                            <span class="mb-1.5 block text-sm font-medium text-slate-700">Kontrak</span>
                            <p class="rp-tetap">{{ $ubah->no_kontrak }} · {{ $ubah->kontrak->nama_mitra }}</p>
                        </div>
                    @else
                        <x-field name="no_kontrak" label="Kontrak" jenis="select" wajib :value="request('kontrak')" class="rp-penuh" data-cari="Cari nomor kontrak atau nama mitra…"
                                 data-hampa="Semua kontrak aktif sudah punya jaminan."
                                 :opsi="$pilihanKontrak->mapWithKeys(fn ($k) => [$k->no_kontrak => $k->no_kontrak.' · '.$k->nama_mitra])->all()" />
                    @endif
                    <x-field name="jenis" label="Jenis jaminan" wajib list="daftar-jenis-jaminan" :value="$ubah?->jenis" />
                    <datalist id="daftar-jenis-jaminan"><option value="BPKB Motor"><option value="BPKB Mobil"><option value="Sertifikat Tanah"><option value="Akta Jual Beli"><option value="Girik"></datalist>
                    <x-field name="tempat_simpan" label="Tempat simpan" :value="$ubah?->tempat_simpan" />
                    <x-field name="alamat_jaminan" label="Alamat jaminan" :value="$ubah?->alamat_jaminan" class="rp-penuh" />
                </div>
            </div>
            <div x-ref="l2" x-show="langkah === 2" x-cloak>
                <div class="rp-grid">
                    <x-field name="tanggal_terima" label="Tanggal masuk" jenis="date" wajib :value="$ubah?->tanggal_terima?->toDateString() ?? now()->toDateString()" :max="now()->toDateString()" />
                    <x-field name="tanggal_kembali" label="Tanggal pengambilan" jenis="date" :value="$ubah?->tanggal_kembali?->toDateString()" :max="now()->toDateString()" data-min-dari="#f-tanggal_terima" />
                    <x-field name="keterangan" label="Keterangan" class="rp-penuh" :value="$ubah?->keterangan" />
                </div>
            </div>
        </x-wizard>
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
                <thead><tr><th>Kontrak</th><th>Jenis jaminan</th><th>Tanggal masuk</th><th>Status</th><th class="aksi">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($daftarJaminan as $j)
                        <tr>
                            <td><a href="{{ route('jaminan.lihat', $j) }}" class="tautan font-semibold">{{ $j->no_kontrak }}</a><p class="rp-sub">{{ $j->kontrak->nama_mitra }}</p></td>
                            <td><a href="{{ route('jaminan.lihat', $j) }}" class="rp-utama hover:underline">{{ $j->jenis }}</a></td>
                            <td class="whitespace-nowrap">{{ Fungsi::tanggal($j->tanggal_terima) }}</td>
                            <td>@if ($j->tanggal_kembali)<x-status nilai="Dikembalikan">Diambil {{ Fungsi::tanggal($j->tanggal_kembali) }}</x-status>@else<x-status nilai="Disimpan" />@endif</td>
                            <td class="aksi" x-data="{ catat: false }">
                                @if ($ops)
                                    <div class="rp-aksi">
                                        <a href="{{ route('jaminan.lihat', $j) }}" class="tautan text-xs font-semibold">Lihat</a>
                                        <span class="rp-pemisah">|</span>
                                        <a href="{{ route('jaminan.edit', $j) }}" class="tautan text-xs">Ubah</a>
                                        <span class="rp-pemisah">|</span>
                                        <a href="{{ route('jaminan.tambah', ['kontrak' => $j->no_kontrak]) }}" class="tautan text-xs">+ Jaminan lain</a>
                                        @if (! $j->tanggal_kembali)
                                            <span class="rp-pemisah">|</span>
                                            <button type="button" class="tautan text-xs" x-on:click="catat = ! catat">Catat diambil</button>
                                        @endif
                                    </div>
                                    @if (! $j->tanggal_kembali)
                                        <form method="POST" action="{{ route('jaminan.kembali', $j) }}" x-show="catat" x-cloak class="mt-2 flex items-center justify-center gap-2">@csrf @method('PUT')
                                            <input type="date" name="tanggal_kembali" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" class="min-h-9 rounded-lg border-0 bg-isian px-2 text-xs ring-1 ring-slate-300">
                                            <x-tombol type="submit" kecil>Simpan</x-tombol>
                                        </form>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-slate-500">Belum ada jaminan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4">{{ $daftarJaminan->links() }}</div>
    </x-kartu>
    @endif
</x-layouts.app>
