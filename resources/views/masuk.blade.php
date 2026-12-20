{{-- Menu Masuk: halaman login dan ganti kata sandi (kartu di tengah, tampilan formal) --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $halaman === 'masuk' ? 'Masuk' : 'Ganti Kata Sandi' }} · SI TJSL PT INTI</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-navy-900 font-sans">
    {{-- Latar formal: gradasi navy, pola titik halus, dan cahaya lembut --}}
    <div class="fixed inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute inset-0 bg-gradient-to-br from-navy-700 via-navy-800 to-navy-950"></div>
        <div class="absolute inset-0 opacity-[0.07]" style="background-image: radial-gradient(#ffffff 1px, transparent 1px); background-size: 22px 22px;"></div>
        <div class="absolute -top-40 left-1/2 h-[32rem] w-[32rem] -translate-x-1/2 rounded-full bg-navy-400/25 blur-3xl"></div>
        <div class="absolute -bottom-48 -right-32 h-[28rem] w-[28rem] rounded-full bg-sky-400/10 blur-3xl"></div>
        <div class="absolute inset-x-0 bottom-0 h-1 bg-gradient-to-r from-transparent via-inti-600 to-transparent"></div>
    </div>

    <main class="relative flex min-h-screen items-center justify-center px-4 py-12">
        <div class="w-full max-w-md">
            <div class="rounded-[2rem] bg-kertas px-8 pb-8 pt-10 shadow-2xl shadow-black/30 ring-1 ring-white/10 sm:px-10">
                <div class="flex flex-col items-center text-center">
                    <x-logo class="!h-24 !w-24 shadow-md ring-1 ring-slate-200" />
                    <p class="mt-5 text-xl font-bold tracking-tight text-navy-800">Sistem Informasi TJSL</p>
                    <p class="mt-1 text-sm text-slate-500">PT INTI (Persero) · Program PUMK</p>
                    <div class="mt-5 h-px w-16 bg-inti-600"></div>
                </div>

                <div class="mt-6">
                    <x-pesan />
                    @if ($halaman === 'masuk')
                        <form method="POST" action="{{ route('masuk') }}" data-tanpa-konfirmasi class="space-y-4" x-data="{ kirim: false, lihat: false }" x-on:submit="kirim = true">
                            @csrf
                            <x-field name="username" label="Username / nomor kontrak" wajib autofocus autocomplete="username" />
                            <div>
                                <label for="f-password" class="mb-1.5 block text-sm font-medium text-slate-700">Kata sandi <span class="text-inti-600">*</span></label>
                                <div class="relative">
                                    <input id="f-password" name="password" :type="lihat ? 'text' : 'password'" required autocomplete="current-password"
                                           class="block min-h-11 w-full rounded-xl border-0 px-3.5 pr-12 text-sm shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-navy-600">
                                    <button type="button" x-on:click="lihat = !lihat" class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-slate-400 hover:text-navy-700" aria-label="Tampilkan kata sandi"><x-ikon nama="mata" /></button>
                                </div>
                            </div>
                            <label class="flex min-h-11 items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="ingat" value="1" class="h-5 w-5 rounded border-slate-300"> Ingat saya</label>
                            <x-tombol type="submit" class="w-full !min-h-12" x-bind:disabled="kirim">Masuk</x-tombol>
                        </form>
                    @else
                        <h1 class="text-center text-lg font-bold text-navy-800">Ganti kata sandi</h1>
                        <p class="mt-1 text-center text-sm text-slate-500">Minimal 8 karakter, huruf dan angka.</p>
                        <form method="POST" action="{{ route('ganti-sandi.simpan') }}" data-judul="Ganti kata sandi?" data-konfirmasi="Kata sandi baru akan dipakai untuk masuk berikutnya." class="mt-6 space-y-4">
                            @csrf @method('PUT')
                            <x-field name="password_lama" label="Kata sandi lama" jenis="password" wajib autocomplete="current-password" />
                            <x-field name="password" label="Kata sandi baru" jenis="password" wajib autocomplete="new-password" />
                            <x-field name="password_confirmation" label="Ulangi kata sandi baru" jenis="password" wajib autocomplete="new-password" />
                            <x-tombol type="submit" class="w-full !min-h-12">Simpan</x-tombol>
                        </form>
                        <form method="POST" action="{{ route('keluar') }}" data-tanpa-konfirmasi class="mt-2">@csrf<x-tombol type="submit" varian="hantu" class="w-full">Keluar</x-tombol></form>
                    @endif
                </div>
            </div>
            @if ($halaman === 'masuk')
                <p class="mt-6 text-center text-sm text-navy-100">Mitra Binaan? <a href="{{ route('portal.login') }}" class="font-semibold text-white hover:underline">Masuk lewat Portal Mitra</a></p>
            @endif
            <p class="mt-3 text-center text-xs text-navy-200/80">© {{ now()->year }} Unit TJSL PT INTI (Persero)</p>
        </div>
    </main>
    <x-konfirmasi />
</body>
</html>
