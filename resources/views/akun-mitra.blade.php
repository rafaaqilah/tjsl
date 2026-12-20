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
    <div class="mb-6 flex flex-wrap items-center gap-3">
        @if ($boleh && $belumPunya)
            <form method="POST" action="{{ route('akun-mitra.semua') }}">@csrf<x-tombol type="submit" ikon="tambah">Buat akun untuk semua kontrak aktif ({{ $belumPunya }})</x-tombol></form>
        @endif
        <p class="text-xs text-slate-500">Username = nomor kontrak. Kata sandi sementara tampil di tabel sampai mitra menggantinya sendiri saat masuk pertama.</p>
    </div>
    @php
        $statusAkun = $filter['status'] ?? '';
        $kartuAkun = [
            ['', 'Semua mitra', $jumlahAkun['semua'], 'Seluruh nomor kontrak', ['#FFFFFF', '#1B2A6B', '#E2E8F0']],
            ['sudah', 'Sudah ada akun', $jumlahAkun['sudah'], 'Akun Portal Mitra sudah dibuat', ['#ECFDF5', '#047857', '#A7F3D0']],
            ['belum', 'Belum ada akun', $jumlahAkun['belum'], 'Perlu dibuatkan akun', ['#FFFBEB', '#B45309', '#FDE68A']],
            ['nonaktif', 'Akun nonaktif', $jumlahAkun['nonaktif'], 'Tidak bisa masuk Portal Mitra', ['#FEF2F2', '#B91C1C', '#FECACA']],
        ];
    @endphp
    <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($kartuAkun as [$nilai, $label, $jml, $ket, [$latar, $teks, $garis]])
            @php $dipilih = (string) $statusAkun === (string) $nilai; @endphp
            <a href="{{ request()->fullUrlWithQuery(['status' => $nilai ?: null, 'page' => null]) }}" class="rp-kartu-ringkas"
               style="background: {{ $latar }}; box-shadow: inset 0 0 0 {{ $dipilih ? '2px '.$teks : '1px '.$garis }}">
                <p class="rp-kr-label" style="color: {{ $teks }}">{{ $label }}</p>
                <p class="rp-kr-nilai" style="color: {{ $teks }}">{{ $jml }}</p>
                <p class="rp-kr-ket">{{ $ket }}</p>
            </a>
        @endforeach
    </div>
    <x-kartu rapat>
        <form method="GET" class="rp-filter border-b border-slate-100 px-6 py-4">
            <x-field name="cari" label="Cari NK / nama" :value="$filter['cari'] ?? null" class="w-56" />
            <x-field name="status" label="Status akun" jenis="select" kosong="Semua" :value="$filter['status'] ?? null" :opsi="['sudah' => 'Sudah ada akun', 'aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'belum' => 'Belum ada akun']" class="w-48" />
            <x-tombol-filter />
        </form>
        <table class="tabel">
            <thead><tr><th>Username (NK)</th><th>Nama Mitra Binaan</th><th>Status kontrak</th><th>Status akun</th><th>Kata sandi terbaru</th><th class="aksi">Aksi</th></tr></thead>
            <tbody>
                @forelse ($daftar as $k)
                    @php $u = $k->pengguna; @endphp
                    <tr>
                        <td class="font-mono font-semibold">{{ $k->no_kontrak }}</td>
                        <td><a href="{{ route('mitra.lihat', $k) }}" class="rp-utama hover:underline">{{ $k->nama_mitra }}</a><p class="rp-sub">{{ $k->no_telp ?: '–' }}</p></td>
                        <td><x-status :nilai="$k->status" /></td>
                        <td>@if ($u)<x-status :nilai="$u->aktif ? 'Aktif' : 'Nonaktif'" />@else<x-status nilai="Belum">Belum ada akun</x-status>@endif</td>
                        <td class="text-xs">
                            @if (! $u)
                                –
                            @elseif ($u->harus_ganti_password && $u->sandi_sementara)
                                <span class="select-all rounded-md bg-amber-50 px-2 py-1 font-mono text-sm font-semibold text-amber-900 ring-1 ring-amber-200">{{ $u->sandi_sementara }}</span>
                                <p class="mt-1 text-slate-500">Sementara · belum diganti mitra</p>
                            @elseif ($u->harus_ganti_password)
                                <span class="text-slate-500">Sementara · belum diganti mitra</span>
                            @else
                                <x-status nilai="Aktif">Sudah diganti mitra</x-status>
                            @endif
                        </td>
                        <td class="aksi">
                            @if ($boleh)
                                @if (! $u)
                                    <form method="POST" action="{{ route('akun-mitra.buat', $k) }}">@csrf<x-tombol type="submit" kecil ikon="tambah">Buat akun</x-tombol></form>
                                @else
                                    <form method="POST" action="{{ route('akun-mitra.status', $u) }}" class="inline">@csrf @method('PUT')<button class="tautan text-xs">{{ $u->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-slate-500">Tidak ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-layouts.app>
