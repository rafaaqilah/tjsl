@props(['judul', 'kecil' => null, 'subjudul' => null])
{{-- Tata letak Portal Mitra Binaan: sidebar biru polos, aksen merah INTI --}}
@php
    $pengguna = auth()->user();
    $menu = [['Beranda', 'portal.index', 'beranda'], ['Konfirmasi Pembayaran', 'portal.konfirmasi', 'unduh'], ['Kartu Piutang', 'portal.kartu', 'kartu'], ['Kritik & Saran', 'portal.kritik', 'pesan']];
    $inisial = collect(explode(' ', $pengguna->nama))->take(2)->map(fn ($k) => mb_substr($k, 0, 1))->join('');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $judul }} · Portal Mitra TJSL PT INTI</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-latar font-sans print:bg-kertas" x-data="{ menuTerbuka: false }">
    <div x-show="menuTerbuka" x-cloak x-on:click="menuTerbuka = false" class="fixed inset-0 z-30 bg-navy-950/40 lg:hidden"></div>
    <aside class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col overflow-hidden bg-navy-800 text-navy-100 transition-transform lg:translate-x-0 print:hidden"
           :class="menuTerbuka ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
        <div class="relative flex items-center gap-3 border-b border-white/10 px-5 py-6">
            <x-logo />
            <div><p class="font-bold leading-tight text-white">Portal Mitra</p><p class="text-xs text-navy-200">TJSL PT INTI</p></div>
        </div>
        <div class="relative mx-4 mt-5 rounded-2xl bg-white/10 px-4 py-3">
            <p class="text-xs text-navy-200">Nomor kontrak</p>
            <p class="font-semibold text-white">{{ $pengguna->no_kontrak }}</p>
            <p class="truncate text-xs text-navy-200">{{ $pengguna->nama }}</p>
        </div>
        <nav class="relative mt-4 flex-1 space-y-1 px-3">
            @foreach ($menu as [$label, $rute, $ikon])
                @php $aktif = request()->routeIs($rute); @endphp
                <a href="{{ route($rute) }}" @class(['flex min-h-12 items-center gap-3 rounded-xl px-4 text-sm font-medium transition', 'bg-kertas text-inti-700 shadow-sm' => $aktif, 'text-navy-100 hover:bg-white/10 hover:text-white' => ! $aktif])>
                    <x-ikon :nama="$ikon" @class(['h-5 w-5', 'text-inti-600' => $aktif, 'text-navy-300' => ! $aktif]) /> {{ $label }}
                </a>
            @endforeach
        </nav>
        <div class="relative space-y-1 border-t border-white/10 px-3 py-4">
            <a href="{{ route('ganti-sandi') }}" class="flex min-h-12 items-center gap-3 rounded-xl px-4 text-sm font-medium text-navy-100 hover:bg-white/10 hover:text-white"><x-ikon nama="kunci" class="h-5 w-5 text-navy-300" /> Ganti Password</a>
            <form method="POST" action="{{ route('keluar') }}" data-tanpa-konfirmasi>@csrf
                <button class="flex min-h-12 w-full items-center gap-3 rounded-xl px-4 text-sm font-medium text-navy-100 hover:bg-inti-600/20 hover:text-white"><x-ikon nama="keluar" class="h-5 w-5 text-navy-300" /> Keluar</button>
            </form>
        </div>
    </aside>

    <div class="lg:pl-64 print:pl-0">
        <header class="flex items-start gap-3 px-4 pt-6 sm:px-8 print:hidden">
            <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-kertas text-slate-600 ring-1 ring-slate-200 lg:hidden" x-on:click="menuTerbuka = true" aria-label="Buka menu"><x-ikon nama="menu" /></button>
            <div class="min-w-0 flex-1">
                @if ($kecil)<p class="text-xs font-medium text-slate-500">{{ $kecil }}</p>@endif
                @if ($subjudul)
                    <h1 class="text-2xl font-bold text-navy-800 sm:text-3xl">{{ $judul }}</h1>
                    <p class="text-sm text-slate-500">{{ $subjudul }}</p>
                @endif
            </div>
            <div class="hidden items-center gap-3 rounded-2xl bg-kertas px-4 py-2 ring-1 ring-slate-200 sm:flex">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-navy-800 text-sm font-semibold text-white">{{ mb_strtoupper($inisial) }}</span>
                <div><p class="text-sm font-semibold text-slate-800">{{ $pengguna->nama }}</p><p class="text-xs text-slate-500">Mitra Binaan · {{ $pengguna->no_kontrak }}</p></div>
            </div>
        </header>
        <main class="px-4 py-6 sm:px-8 print:p-0">
            <x-pesan />
            {{ $slot }}
        </main>
    </div>
    <x-konfirmasi />
</body>
</html>
