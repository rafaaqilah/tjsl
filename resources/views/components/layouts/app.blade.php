@props(['judul', 'subjudul' => null])
@php
    $pengguna = auth()->user();
    $menu = \App\Support\Fungsi::menu($pengguna);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $judul }} · SI TJSL PT INTI</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/rapi.css') }}?v={{ @filemtime(public_path('css/rapi.css')) }}">
    <script src="{{ asset('js/isian.js') }}?v={{ @filemtime(public_path('js/isian.js')) }}" defer></script>
</head>
<body class="min-h-screen font-sans print:bg-kertas"
      x-data="badgeTjsl('{{ route('badge') }}', {{ (int) config('tjsl.polling_detik') }})" x-init="mulai()">

    <div x-show="menuTerbuka" x-cloak x-on:click="menuTerbuka = false" class="fixed inset-0 z-30 bg-navy-950/50 lg:hidden"></div>

    <aside class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-navy-800 text-navy-100 transition-transform lg:translate-x-0 print:hidden"
           :class="menuTerbuka ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
        <div class="flex h-20 items-center gap-3 border-b border-white/10 px-5">
            <x-logo />
            <div class="min-w-0">
                <p class="text-base font-bold leading-tight text-white">SI TJSL</p>
                <p class="truncate text-xs text-navy-200">PT INTI (Persero) · Program PUMK</p>
            </div>
            <button type="button" class="ml-auto inline-flex h-11 w-11 items-center justify-center rounded-xl hover:bg-white/10 lg:hidden" x-on:click="menuTerbuka = false" aria-label="Tutup menu">
                <x-ikon nama="tutup" />
            </button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-4 py-5" aria-label="Menu utama">
            @php
                $ikonKelompok = ['Master Data' => 'daftar', 'Transaksi' => 'uang', 'Laporan' => 'rekap', 'Kritik & Saran' => 'pesan', 'Utama' => 'beranda'];
                $tautan = fn (bool $aktif) => 'group flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-medium transition '
                    .($aktif ? 'bg-kertas text-navy-800 shadow-sm' : 'text-navy-100 hover:bg-white/10 hover:text-white');
            @endphp
            @foreach ($menu as $judulKelompok => $daftarItem)
                @php
                    $ruteKelompok = array_column($daftarItem, 1);
                    $adaAktif = collect($ruteKelompok)->contains(fn ($r) => request()->routeIs($r, $r.'.*'));
                    $kunciBadge = \Illuminate\Support\Js::from($ruteKelompok);
                @endphp
                @if (count($daftarItem) === 1)
                    {{-- Kelompok berisi satu menu langsung tampil sebagai tautan --}}
                    @php [$label, $rute, $ikon] = $daftarItem[0]; @endphp
                    <a href="{{ route($rute) }}" class="{{ $tautan($adaAktif) }}" @if ($adaAktif) aria-current="page" @endif>
                        <x-ikon :nama="$ikon" @class(['h-5 w-5 shrink-0', 'text-inti-600' => $adaAktif, 'text-navy-300 group-hover:text-white' => ! $adaAktif]) />
                        <span class="flex-1">{{ $label }}</span>
                        <span x-cloak x-show="(angka['{{ $rute }}'] ?? 0) > 0" x-text="angka['{{ $rute }}']" class="inline-flex min-w-6 items-center justify-center rounded-full bg-inti-600 px-2 text-xs font-semibold leading-6 text-white"></span>
                    </a>
                @else
                    <div x-data="{ buka: {{ $adaAktif ? 'true' : 'false' }} }">
                        <button type="button" x-on:click="buka = !buka" :aria-expanded="buka"
                                @class(['group flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-semibold transition hover:bg-white/10',
                                        'text-white' => $adaAktif, 'text-navy-100' => ! $adaAktif])>
                            <x-ikon :nama="$ikonKelompok[$judulKelompok] ?? 'daftar'" @class(['h-5 w-5 shrink-0', 'text-inti-200' => $adaAktif, 'text-navy-300 group-hover:text-white' => ! $adaAktif]) />
                            <span class="flex-1 text-left">{{ $judulKelompok }}</span>
                            <span x-cloak x-show="!buka && {{ $kunciBadge }}.reduce((t, r) => t + (angka[r] ?? 0), 0) > 0"
                                  x-text="{{ $kunciBadge }}.reduce((t, r) => t + (angka[r] ?? 0), 0)"
                                  class="inline-flex min-w-6 items-center justify-center rounded-full bg-inti-600 px-2 text-xs font-semibold leading-6 text-white"></span>
                            <svg class="h-4 w-4 shrink-0 text-navy-300 transition-transform" :class="buka && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                        </button>
                        <ul x-show="buka" x-collapse @if (! $adaAktif) x-cloak @endif class="ml-5 mt-1 space-y-0.5 border-l border-white/10 pl-3">
                            @foreach ($daftarItem as [$label, $rute, $ikon])
                                @php $aktif = request()->routeIs($rute, $rute.'.*') && ! ($rute === 'laporan' && ! request()->routeIs('laporan')); @endphp
                                <li>
                                    <a href="{{ route($rute) }}" @if ($aktif) aria-current="page" @endif
                                       @class(['flex min-h-10 items-center gap-2 rounded-lg px-3 text-sm transition',
                                               'bg-kertas font-semibold text-navy-800 shadow-sm' => $aktif,
                                               'text-navy-200 hover:bg-white/10 hover:text-white' => ! $aktif])>
                                        <span class="flex-1">{{ $label }}</span>
                                        <span x-cloak x-show="(angka['{{ $rute }}'] ?? 0) > 0" x-text="angka['{{ $rute }}']" class="inline-flex min-w-6 items-center justify-center rounded-full bg-inti-600 px-2 text-xs font-semibold leading-6 text-white"></span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endforeach
        </nav>

        <div class="border-t border-white/10 p-4">
            <p class="truncate text-sm font-semibold text-white">{{ $pengguna->nama }}</p>
            <p class="truncate text-xs text-navy-200">{{ $pengguna->peran }} · {{ $pengguna->username }}</p>
        </div>
    </aside>

    <div class="lg:pl-72 print:pl-0">
        <header class="sticky top-0 z-20 border-b border-slate-200/80 bg-latar/90 backdrop-blur print:hidden">
            <div class="flex h-20 items-center gap-3 px-4 sm:px-8">
                <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-slate-600 hover:bg-kertas lg:hidden" x-on:click="menuTerbuka = true" aria-label="Buka menu">
                    <x-ikon nama="menu" kelas="h-6 w-6" />
                </button>
                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-xl font-bold text-navy-800 sm:text-2xl">{{ $judul }}</h1>
                    @if ($subjudul)<p class="truncate text-sm text-slate-500">{{ $subjudul }}</p>@endif
                </div>
                @unless ($pengguna->punyaPeran(\App\Models\User::MANAGER))
                <a href="{{ route('dashboard') }}" class="relative inline-flex h-11 w-11 items-center justify-center rounded-xl text-slate-600 hover:bg-kertas" aria-label="Pekerjaan menunggu">
                    <x-ikon nama="lonceng" kelas="h-6 w-6" />
                    <span x-cloak x-show="(angka.total ?? 0) > 0" x-text="angka.total"
                          class="absolute -right-0.5 -top-0.5 inline-flex min-w-5 items-center justify-center rounded-full bg-inti-600 px-1.5 text-[11px] font-bold leading-5 text-white"></span>
                </a>
                @endunless
                <div class="relative" x-data="{ buka: false }">
                    <button type="button" x-on:click="buka = !buka" class="flex min-h-11 items-center gap-3 rounded-xl px-2 hover:bg-kertas" aria-label="Menu akun">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-navy-800 text-sm font-semibold text-white">{{ mb_strtoupper(mb_substr($pengguna->nama, 0, 1)) }}</span>
                        <span class="hidden text-left sm:block">
                            <span class="block text-sm font-semibold leading-tight text-slate-800">{{ $pengguna->nama }}</span>
                            <span class="block text-xs text-slate-500">{{ $pengguna->peran }}</span>
                        </span>
                    </button>
                    <div x-show="buka" x-cloak x-on:click.outside="buka = false" class="absolute right-0 z-40 mt-2 w-56 overflow-hidden rounded-2xl bg-kertas shadow-lg ring-1 ring-slate-200">
                        <a href="{{ route('ganti-sandi') }}" class="flex min-h-11 items-center gap-3 px-4 text-sm text-slate-700 hover:bg-slate-50"><x-ikon nama="kunci" class="text-slate-400" /> Ganti kata sandi</a>
                        <form method="POST" action="{{ route('keluar') }}" data-tanpa-konfirmasi>@csrf
                            <button type="submit" class="flex min-h-11 w-full items-center gap-3 px-4 text-left text-sm text-inti-700 hover:bg-inti-50"><x-ikon nama="keluar" /> Keluar</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="px-4 py-6 sm:px-8 sm:py-8 print:p-0">
            <x-pesan />
            {{ $slot }}
        </main>

        <footer class="px-4 pb-8 text-xs text-slate-400 sm:px-8 print:hidden">SI TJSL · Unit TJSL PT INTI (Persero) · Program PUMK</footer>
    </div>
    <x-konfirmasi />
</body>
</html>
