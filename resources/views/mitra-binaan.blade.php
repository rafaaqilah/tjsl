@php
    use App\Support\Fungsi;
    $bolehEntry = auth()->user()->punyaPeran('Staf Operasional');
    $halaman = $halaman ?? 'daftar';
@endphp
<x-layouts.app judul="Mitra Binaan" subjudul="Mitra yang sudah diterima dan memiliki kontrak · satu baris per nomor kontrak">
    <div>
        @if ($halaman === 'form')
            <div class="mb-6"><x-tombol :href="route('mitra')" varian="sekunder" ikon="kembali">Kembali ke daftar Mitra Binaan</x-tombol></div>
        @endif

        @if ($ubah && $bolehEntry && $halaman === 'form')
            <x-kartu :judul="'Ubah data mitra '.$ubah->no_kontrak" keterangan="Ketentuan pinjaman diubah di menu Kontrak" class="mb-6">
                <form method="POST" action="{{ route('mitra.ubah', $ubah) }}">
                    @csrf @method('PUT')
                    <div class="rp-kelompok">
                        <div class="rp-bagian-judul"><div><p class="rp-judul">Identitas</p><p class="rp-ket">No. kontrak (ID Mitra) tidak bisa diubah</p></div></div>
                        <div class="rp-grid rp-3">
                            <div><span class="mb-1.5 block text-sm font-medium text-slate-700">ID Mitra (No. kontrak)</span><p class="rp-tetap">{{ $ubah->no_kontrak }}</p></div>
                            <x-field name="nama_mitra" label="Nama pemilik" wajib :value="$ubah->nama_mitra" />
                            <x-field name="no_ktp" label="No. KTP" inputmode="numeric" :value="$ubah->no_ktp" />
                            <x-field name="no_telp" label="No. telepon / WhatsApp" :value="$ubah->no_telp" />
                            <x-field name="alamat" label="Alamat rumah" :value="$ubah->alamat" class="rp-2" />
                        </div>
                    </div>
                    <div class="rp-kelompok">
                        <div class="rp-bagian-judul"><div><p class="rp-judul">Usaha &amp; lokasi</p><p class="rp-ket">Lokasi = kabupaten/kota dan provinsi</p></div></div>
                        <div class="rp-grid rp-3">
                            <x-field name="nama_usaha" label="Nama perusahaan / usaha" :value="$ubah->nama_usaha" />
                            <x-field name="sektor" label="Sektor usaha" jenis="select" wajib :value="$ubah->sektor" :opsi="array_combine(config('tjsl.sektor'), config('tjsl.sektor'))" />
                            <x-field name="mulai_usaha" label="Mulai usaha" jenis="date" :max="now()->toDateString()" :value="$ubah->mulai_usaha?->toDateString()" />
                            <x-pilih-wilayah :provinsi="$ubah->provinsi" :kabupaten="$ubah->kabupaten" />
                            <div class="rp-spasi"></div>
                            <x-field name="alamat_usaha" label="Alamat usaha" :value="$ubah->alamat_usaha" class="rp-penuh" />
                        </div>
                    </div>
                    <p class="mt-4 rounded-xl px-4 py-2.5 text-sm" style="background:#EFF6FF;color:#1E3A8A;box-shadow:inset 0 0 0 1px #BFDBFE">Perubahan di sini ikut memperbarui data proposal asal{{ $ubah->id_proposal ? ' ('.($ubah->proposal?->nomor ?? '').')' : '' }} dan nama akun Portal Mitra, supaya data di semua menu tetap sama.</p>
                    <div class="rp-kaki-form">
                        <x-tombol :href="route('mitra.lihat', $ubah)" varian="sekunder">Batal</x-tombol>
                        <x-tombol type="submit" ikon="centang">Simpan perubahan</x-tombol>
                    </div>
                </form>
            </x-kartu>
        @endif

        @if ($halaman === 'daftar')
        @php
            $statusAktif = $filter['status'] ?? null;
            $kartuStatus = [
                ['', 'Semua', $jumlahStatus->sum(), 'Seluruh Mitra Binaan', ['#FFFFFF', '#1B2A6B', '#E2E8F0']],
                ['Aktif', 'Aktif', $jumlahStatus['Aktif'] ?? 0, 'Masih mencicil, ada sisa piutang', ['#EFF6FF', '#1D4ED8', '#BFDBFE']],
                ['Lunas', 'Lunas', $jumlahStatus['Lunas'] ?? 0, 'Pinjaman sudah selesai dibayar', ['#F5F3FF', '#6D28D9', '#DDD6FE']],
            ];
            if (($jumlahStatus['Hapus Buku'] ?? 0) > 0) {
                $kartuStatus[] = ['Hapus Buku', 'Hapus Buku', $jumlahStatus['Hapus Buku'], 'Piutang dihapusbukukan', ['#FEF2F2', '#B91C1C', '#FECACA']];
            }
        @endphp
        <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($kartuStatus as [$nilai, $label, $jml, $ket, [$latar, $teks, $garis]])
                @php $dipilih = (string) $statusAktif === (string) $nilai; @endphp
                <a href="{{ request()->fullUrlWithQuery(['status' => $nilai ?: null, 'page' => null]) }}" class="rounded-2xl p-4 shadow-sm transition"
                   style="background: {{ $latar }}; box-shadow: inset 0 0 0 {{ $dipilih ? '2px '.$teks : '1px '.$garis }}">
                    <p class="text-xs font-semibold uppercase tracking-wide" style="color: {{ $teks }}">{{ $label }}</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums" style="color: {{ $teks }}">{{ $jml }}</p>
                    <p class="text-xs text-slate-600">{{ $ket }}</p>
                </a>
            @endforeach
        </div>
        <x-kartu rapat>
            <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-slate-100 px-6 py-4">
                @if ($statusAktif)<input type="hidden" name="status" value="{{ $statusAktif }}">@endif
                <x-field name="cari" label="Cari" :value="$filter['cari'] ?? null" placeholder="No kontrak, nama, usaha" class="w-full sm:w-64" />
                <x-pilih-wilayah :provinsi="$filter['provinsi'] ?? null" :kabupaten="$filter['kabupaten'] ?? null" :wajib="false" kosong="Semua" />
                <x-field name="sektor" label="Sektor" jenis="select" kosong="Semua" :value="$filter['sektor'] ?? null" :opsi="array_combine(config('tjsl.sektor'), config('tjsl.sektor'))" class="w-40" />
                <x-tombol-filter />
            </form>
            <div class="overflow-x-auto">
                <table class="tabel">
                    <thead><tr><th>NK</th><th>Nama / usaha</th><th>Wilayah</th><th class="angka">Pinjaman</th><th>Status</th><th class="aksi">Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($daftarMitra as $m)
                            <tr>
                                <td class="whitespace-nowrap font-semibold"><a href="{{ route('mitra.lihat', $m) }}" class="tautan">{{ $m->no_kontrak }}</a></td>
                                <td><a href="{{ route('mitra.lihat', $m) }}" class="font-medium text-slate-800 hover:underline">{{ $m->nama_mitra }}</a><p class="rp-sub">{{ $m->nama_usaha ? $m->nama_usaha.' · ' : '' }}{{ $m->sektor }}</p></td>
                                <td>{{ $m->kabupaten }}<p class="text-xs text-slate-500">{{ $m->provinsi }}</p></td>
                                <td class="angka">{{ Fungsi::angka($m->pinjaman) }}</td>
                                <td><x-status :nilai="$m->status" /></td>
                                <td class="aksi">
                                    <div class="rp-aksi">
                                        <a href="{{ route('mitra.lihat', $m) }}" class="tautan text-xs font-semibold">Lihat</a>
                                        <span class="rp-pemisah">|</span>
                                        <a href="{{ route('kartu-piutang', ['kontrak' => $m->no_kontrak]) }}" class="tautan text-xs">Kartu</a>
                                        @if ($bolehEntry)<span class="rp-pemisah">|</span><a href="{{ route('mitra.edit', $m) }}" class="tautan text-xs">Ubah</a>@endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-10 text-center text-slate-500">Belum ada Mitra Binaan yang cocok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4">{{ $daftarMitra->links() }}</div>
        </x-kartu>
        @endif
    </div>
</x-layouts.app>
