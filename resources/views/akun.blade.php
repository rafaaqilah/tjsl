@php $akt = auth()->user()->punyaPeran('Staf Akuntansi', 'Staf Operasional'); @endphp
<x-layouts.app judul="Daftar Akun (COA)" subjudul="Bagan akun · kode masih ILUSTRASI">
    @if (($halaman ?? 'daftar') === 'form' && $akt)
        <div class="mb-6"><x-tombol :href="route('akun')" varian="sekunder" ikon="kembali">Kembali ke daftar akun</x-tombol></div>
        <x-kartu :judul="$ubah ? 'Ubah akun '.$ubah->kode : 'Input akun baru'" class="mb-6">
            <form method="POST" action="{{ route('akun.simpan') }}" class="grid gap-4 md:grid-cols-3 xl:grid-cols-6"
                  data-judul="{{ $ubah ? 'Simpan perubahan akun?' : 'Tambah akun baru?' }}" data-konfirmasi="Pastikan kode, nama, golongan, dan saldo normal sudah benar. Akun dipakai di jurnal dan laporan keuangan.">
                @csrf
                <input type="hidden" name="mode" value="{{ $ubah ? 'ubah' : 'tambah' }}">
                <x-field name="kode" label="Kode" wajib :value="$ubah?->kode" :readonly="(bool) $ubah" />
                <x-field name="nama" label="Nama akun" wajib :value="$ubah?->nama" class="md:col-span-2" />
                <x-field name="golongan" label="Golongan" jenis="select" wajib :value="$ubah?->golongan" :opsi="array_combine(\App\Models\Akun::GOLONGAN, \App\Models\Akun::GOLONGAN)" />
                <x-field name="posisi" label="Saldo normal" jenis="select" wajib :kosong="false" :value="$ubah?->posisi" :opsi="['D' => 'Debet', 'K' => 'Kredit']" />
                <div class="flex flex-col justify-end gap-1 text-sm">
                    <label class="flex min-h-9 items-center gap-2"><input type="checkbox" name="aktif" value="1" @checked(old('aktif', $ubah?->aktif ?? true)) class="h-5 w-5 rounded"> Aktif</label>
                </div>
                <div class="flex justify-end gap-3 md:col-span-3 xl:col-span-6">
                    <x-tombol :href="route('akun')" varian="sekunder">Batal</x-tombol>
                    <x-tombol type="submit" ikon="centang">Simpan akun</x-tombol>
                </div>
            </form>
        </x-kartu>
    @else
    @if ($akt)<x-tombol :href="route('akun.tambah')" ikon="tambah" class="mb-6">Input akun</x-tombol>@endif
    <x-kartu rapat>
        <table class="tabel">
            <thead><tr><th>Kode</th><th>Nama akun</th><th>Saldo normal</th><th>Status</th><th class="aksi">Aksi</th></tr></thead>
            @foreach ($daftarAkun as $golongan => $daftar)
                <tbody>
                    <tr class="bg-slate-50/70"><td colspan="5" class="text-xs font-semibold uppercase tracking-wide text-navy-700">{{ $golongan }}</td></tr>
                    @foreach ($daftar as $a)
                        <tr>
                            <td class="font-mono text-xs">{{ $a->kode }}</td>
                            <td>{{ $a->nama }}</td>
                            <td>{{ $a->posisi === 'D' ? 'Debet' : 'Kredit' }}</td>
                            <td><x-status :nilai="$a->aktif ? 'Aktif' : 'Nonaktif'" /></td>
                            <td class="aksi">@if ($akt)<a class="tautan text-xs" href="{{ route('akun.edit', $a) }}">Ubah</a>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            @endforeach
        </table>
    </x-kartu>
    @endif
</x-layouts.app>
