@props(['judul'])
{{-- Tata letak sederhana untuk halaman masuk dan Portal Mitra Binaan --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $judul }} · SI TJSL PT INTI</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans">
    @auth
        <header class="bg-navy-800 text-white">
            <div class="mx-auto flex h-20 max-w-6xl items-center gap-3 px-4 sm:px-8">
                <x-logo />
                <div class="min-w-0 flex-1">
                    <p class="font-bold leading-tight">SI TJSL · Portal Mitra Binaan</p>
                    <p class="truncate text-xs text-navy-200">{{ auth()->user()->nama }} · {{ auth()->user()->username }}</p>
                </div>
                <a href="{{ route('ganti-sandi') }}" class="hidden min-h-11 items-center rounded-xl px-3 text-sm text-navy-100 hover:bg-white/10 sm:inline-flex">Ganti sandi</a>
                <form method="POST" action="{{ route('keluar') }}">@csrf
                    <button class="inline-flex min-h-11 items-center gap-2 rounded-xl px-3 text-sm font-semibold hover:bg-white/10"><x-ikon nama="keluar" /> Keluar</button>
                </form>
            </div>
        </header>
    @endauth
    <main {{ $attributes->merge(['class' => 'mx-auto max-w-6xl px-4 py-8 sm:px-8']) }}>
        <x-pesan />
        {{ $slot }}
    </main>
</body>
</html>
