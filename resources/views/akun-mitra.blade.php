@php $boleh = auth()->user()->punyaPeran('Staf Operasional', 'Admin'); @endphp
<x-layouts.app judul="Akun Mitra Binaan" subjudul="Akun login Portal Mitra · username = nomor kontrak · kata sandi sementara diganti sendiri oleh mitra">
    @if (session('akun_baru'))
        {{-- Info akun tetap tampil sampai ditutup sendiri, tidak hilang otomatis --}}
        <div x-data="{ tampil: true, salin(teks, el) { navigator.clipboard?.writeText(teks); el.textContent = 'Tersalin'; setTimeout(() => el.textContent = 'Salin', 1500); } }" x-show="tampil"
             class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-sm text-emerald-900" role="status">
            <div class="flex items-start gap-3">
                <x-ikon nama="centang" class="mt-0.5 h-6 w-6 shrink-0 text-emerald-600" />
                <div class="min-w-0 flex-1">
                    <p class="text-base font-semibold">{{ session('akun_baru.judul') }}</p>
                    <p class="mt-0.5 text-emerald-800">Sampaikan username dan kata sandi ini ke mitra. Kata sandi juga tetap bisa dilihat di kolom <strong>Kata sandi terbaru</strong> sampai mitra menggantinya.</p>
                </div>
                <button type="button" x-on:click="tampil = false" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-emerald-700 hover:bg-emerald-100" aria-label="Tutup"><x-ikon nama="tutup" /></button>
            </div>
            <div class="mt-4 overflow-x-auto rounded-xl bg-white ring-1 ring-emerald-200">
                <table class="w-full text-left text-sm">
                    <thead class="bg-emerald-100/60 text-xs uppercase tracking-wide text-emerald-800"><tr><th class="px-4 py-2">Username (NK)</th><th class="px-4 py-2">Nama</th><th class="px-4 py-2">Kata sandi sementara</th></tr></thead>
                    <tbody class="divide-y divide-emerald-100">
                        @foreach (session('akun_baru.daftar') as [$nk, $nama, $sandi])
                            <tr>
                                <td class="px-4 py-2 font-mono font-semibold text-slate-800">{{ $nk }}</td>
                                <td class="px-4 py-2 text-slate-700">{{ $nama }}</td>
                                <td class="px-4 py-2"><span class="select-all font-mono font-semibold text-slate-900">{{ $sandi }}</span>
                                    <button type="button" class="ml-2 rounded-md px-2 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-300 hover:bg-emerald-50" x-on:click="salin({{ \Illuminate\Support\Js::from('Username: '.$nk.' | Kata sandi: '.$sandi) }}, $el)">Salin</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
    <x-kartu class="mb-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="text-sm text-slate-600">
                <p><strong>{{ $belumPunya }}</strong> kontrak aktif belum punya akun.</p>
                <p class="text-xs">Kata sandi sementara terbaru tampil di tabel sampai mitra menggantinya sendiri saat masuk pertama.</p>
            </div>
            @if ($boleh && $belumPunya)
                <form method="POST" action="{{ route('akun-mitra.semua') }}">@csrf<x-tombol type="submit" ikon="tambah">Buat akun untuk semua ({{ $belumPunya }})</x-tombol></form>
            @endif
        </div>
    </x-kartu>
    <x-kartu rapat>
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-slate-100 px-6 py-4">
            <x-field name="cari" label="Cari NK / nama" :value="$filter['cari'] ?? null" class="w-56" />
            <x-field name="status" label="Status akun" jenis="select" kosong="Semua" :value="$filter['status'] ?? null" :opsi="['belum' => 'Belum punya akun', 'aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']" class="w-48" />
            <x-tombol-filter />
        </form>
        <table class="tabel">
            <thead><tr><th>Username (NK)</th><th>Nama Mitra Binaan</th><th>Wilayah</th><th>Status kontrak</th><th>Akun</th><th>Kata sandi terbaru</th><th></th></tr></thead>
            <tbody>
                @forelse ($daftar as $k)
                    @php $u = $k->pengguna; @endphp
                    <tr>
                        <td class="font-mono font-semibold">{{ $k->no_kontrak }}</td>
                        <td>{{ $k->nama_mitra }}<p class="text-xs text-slate-500">{{ $k->no_telp }}</p></td>
                        <td>{{ $k->kabupaten }}</td>
                        <td><x-status :nilai="$k->status" /></td>
                        <td>@if ($u)<x-status :nilai="$u->aktif ? 'Aktif' : 'Nonaktif'" />@else<x-status nilai="Menunggu">Belum ada</x-status>@endif</td>
                        <td class="text-xs">
                            @if (! $u)
                                –
                            @elseif ($u->harus_ganti_password && $u->sandi_sementara)
                                <span class="select-all rounded-md bg-amber-50 px-2 py-1 font-mono text-sm font-semibold text-amber-900 ring-1 ring-amber-200">{{ $u->sandi_sementara }}</span>
                                <p class="mt-1 text-slate-500">Sementara · belum diganti mitra</p>
                            @elseif ($u->harus_ganti_password)
                                <span class="text-slate-500">Sementara (klik Reset sandi untuk membuat baru)</span>
                            @else
                                <x-status nilai="Aktif">Sudah diganti mitra</x-status>
                            @endif
                        </td>
                        <td class="whitespace-nowrap text-right">
                            @if ($boleh)
                                @if (! $u)
                                    <form method="POST" action="{{ route('akun-mitra.buat', $k) }}">@csrf<x-tombol type="submit" kecil ikon="tambah">Buat akun</x-tombol></form>
                                @else
                                    <form method="POST" action="{{ route('akun-mitra.reset', $u) }}" class="inline">@csrf @method('PUT')<button class="tautan text-xs">Reset sandi</button></form>
                                    <form method="POST" action="{{ route('akun-mitra.status', $u) }}" class="ml-3 inline">@csrf @method('PUT')<button class="tautan text-xs">{{ $u->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-10 text-center text-slate-500">Tidak ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-layouts.app>
