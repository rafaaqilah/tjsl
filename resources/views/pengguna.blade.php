@php use App\Models\User; @endphp
<x-layouts.app judul="Kelola Pengguna" subjudul="Akun Tim TJSL · akun Mitra Binaan dibuat dari menu Kontrak">
    @if (($halaman ?? 'daftar') === 'form')
    <div class="mb-6"><x-tombol :href="route('pengguna')" varian="sekunder" ikon="kembali">Kembali ke daftar pengguna</x-tombol></div>
    <x-kartu judul="Tambah pengguna Tim TJSL" class="mb-6">
        <form method="POST" action="{{ route('pengguna.simpan') }}" class="grid gap-4 md:grid-cols-4">
            @csrf
            <x-field name="nama" label="Nama" wajib />
            <x-field name="username" label="Username" wajib />
            <x-field name="peran" label="Peran" jenis="select" wajib :opsi="array_combine($p = [User::OPERASIONAL, User::AKUNTANSI, User::MANAGER, User::ADMIN], $p)" />
            <div class="flex items-end"><x-tombol type="submit" ikon="tambah">Buat akun</x-tombol></div>
        </form>
    </x-kartu>
    @else
    <x-tombol :href="route('pengguna.tambah')" ikon="tambah" class="mb-6">Tambah pengguna</x-tombol>
    <x-kartu rapat>
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-slate-100 px-6 py-4">
            <x-field name="cari" label="Cari" :value="$filter['cari'] ?? null" class="w-56" />
            <x-field name="peran" label="Peran" jenis="select" kosong="Semua" :value="$filter['peran'] ?? null" :opsi="array_combine(User::SEMUA_PERAN, User::SEMUA_PERAN)" class="w-48" />
            <x-tombol-filter />
        </form>
        <table class="tabel">
            <thead><tr><th>Username</th><th>Nama</th><th>Peran</th><th>Status</th><th>Ganti sandi</th><th class="aksi">Aksi</th></tr></thead>
            <tbody>
                @foreach ($daftarPengguna as $u)
                    <tr>
                        <td class="font-mono text-xs font-semibold">{{ $u->username }}</td>
                        <td>{{ $u->nama }}</td>
                        <td>{{ $u->peran }}</td>
                        <td><x-status :nilai="$u->aktif ? 'Aktif' : 'Nonaktif'" /></td>
                        <td class="text-xs">{{ $u->harus_ganti_password ? 'Belum' : 'Sudah' }}</td>
                        <td class="aksi">
                            <div class="rp-aksi">
                            <form method="POST" action="{{ route('pengguna.status', $u) }}" class="inline">@csrf @method('PUT')<button class="tautan text-xs">{{ $u->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                            <span class="rp-pemisah">|</span>
                            <form method="POST" action="{{ route('pengguna.reset', $u) }}" class="inline">@csrf @method('PUT')<button class="tautan text-xs">Reset sandi</button></form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-6 py-4">{{ $daftarPengguna->links() }}</div>
    </x-kartu>
    @endif
</x-layouts.app>
