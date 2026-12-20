@props(['judul', 'kecil' => null, 'subjudul' => null, 'kolektibilitas' => null, 'tanpaKepala' => false])
{{--
    Tata letak Portal Mitra Binaan.
    "Shell" bersudut membulat bergradasi navy -> biru, sidebar navy polos di kiri,
    area konten terang (#F5F8FC) menempel di kanan sidebar. Menu aktif berupa tab putih
    yang menyambung ke area konten (sudut lengkung terbalik).
    Gaya ditulis di <style> di bawah (awalan pm-), jadi tidak perlu build ulang Tailwind.
--}}
@php
    use App\Support\Fungsi as F;

    $pengguna = auth()->user();
    $kontrakSaya = $pengguna->kontrak;
    $kolektibilitas ??= $kontrakSaya ? F::posisi($kontrakSaya, now()->toDateString())['kolektibilitas'] : null;
    $menu = [
        ['Beranda', 'portal.index', 'M2.25 12l8.954-8.955a1.126 1.126 0 0 1 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25'],
        ['Konfirmasi Pembayaran', 'portal.konfirmasi', 'M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5'],
        ['Kartu Piutang', 'portal.kartu', 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z'],
        ['Kritik & Saran', 'portal.kritik', 'M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z'],
    ];
    $warnaKolektibilitas = [
        'Lancar' => 'pm-pil-hijau', 'Kurang Lancar' => 'pm-pil-kuning', 'Diragukan' => 'pm-pil-oranye', 'Macet' => 'pm-pil-merah',
        'Lunas' => 'pm-pil-hijau',
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $judul }} · Portal Mitra TJSL PT INTI</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/rapi.css') }}?v={{ @filemtime(public_path('css/rapi.css')) }}">
    <script src="{{ asset('js/isian.js') }}?v={{ @filemtime(public_path('js/isian.js')) }}" defer></script>
    <style>
        /* ===== Dasar ===== */
        .pm-body {
            min-height: 100vh;
            background: linear-gradient(165deg, #1B2A6B 0%, #1F4AA0 100%) fixed;
            font-family: 'Plus Jakarta Sans Variable', 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            color: #14215A;
        }
        .pm-shell {
            position: relative;
            display: flex;
            min-height: 100vh;
            margin: 0;
            background: transparent;
        }

        /* ===== Sidebar ===== */
        .pm-sidebar {
            display: flex;
            width: 272px;
            flex-shrink: 0;
            flex-direction: column;
            padding: 30px 0 30px 24px;
            color: #fff;
        }
        .pm-merek { display: flex; align-items: center; gap: 12px; padding-right: 22px; }
        .pm-merek-logo {
            display: flex; height: 44px; align-items: center; border-radius: 12px; background: #fff; padding: 0 12px;
        }
        .pm-merek-logo img { height: 22px; width: auto; }
        .pm-merek p { line-height: 1.2; }
        .pm-merek-judul { font-size: 16px; font-weight: 800; }
        .pm-merek-sub { margin-top: 2px; font-size: 12px; color: #BFD2F5; }

        .pm-kartu-kontrak {
            margin: 24px 22px 0 0;
            border-radius: 20px;
            background: #fff;
            padding: 16px 18px 18px;
            color: #14215A;
            box-shadow: 0 16px 30px -18px rgba(5, 12, 40, .6);
        }
        .pm-kartu-kontrak-atas { display: flex; align-items: center; justify-content: space-between; }
        .pm-label-kecil { font-size: 12.5px; font-weight: 500; color: #64748B; }
        .pm-nomor-kontrak {
            margin-top: 4px;
            font-size: 28px;
            font-weight: 800;
            line-height: 1.15;
            letter-spacing: -.01em;
            background: linear-gradient(90deg, #1B2A6B, #1F4AA0 60%, #13A8E0);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            word-break: break-all;
        }
        .pm-pil-baris { margin-top: 10px; display: flex; flex-wrap: wrap; gap: 6px; }
        .pm-pil {
            display: inline-flex; align-items: center; gap: 6px; border-radius: 9999px; padding: 4px 10px;
            font-size: 12px; font-weight: 700; line-height: 1.3; white-space: nowrap;
        }
        .pm-pil-titik::before { content: ''; height: 7px; width: 7px; border-radius: 9999px; background: currentColor; }
        .pm-pil-hijau { background: #E3F8EC; color: #13834A; }
        .pm-pil-kuning { background: #FEF6D8; color: #A16207; }
        .pm-pil-oranye { background: #FFEDD5; color: #C2410C; }
        .pm-pil-merah { background: #FEE2E2; color: #B91C1C; }
        .pm-pil-biru { background: #E0F2FE; color: #0B79B3; }
        .pm-pil-abu { background: #EEF2F7; color: #475569; }
        .pm-pil-navy { background: #EEF2FB; color: #1B2A6B; }

        .pm-tombol-ikon {
            display: inline-flex; height: 34px; width: 34px; align-items: center; justify-content: center;
            border-radius: 10px; background: #F1F5FB; color: #1B2A6B; transition: background .15s;
        }
        .pm-tombol-ikon:hover { background: #E2EAF6; }

        .pm-menu-judul { margin: 30px 0 10px 14px; font-size: 11.5px; font-weight: 700; letter-spacing: .16em; color: #9DB3E3; }
        .pm-menu { display: grid; gap: 4px; }
        .pm-menu a, .pm-menu button {
            position: relative;
            display: flex;
            width: 100%;
            min-height: 50px;
            align-items: center;
            gap: 14px;
            border-radius: 16px 0 0 16px;
            padding: 0 16px;
            font-size: 15px;
            font-weight: 500;
            color: #E4ECFB;
            text-align: left;
            transition: background .15s, color .15s;
        }
        .pm-menu a:hover, .pm-menu button:hover { background: rgba(255, 255, 255, .08); color: #fff; }
        .pm-menu svg { height: 21px; width: 21px; flex-shrink: 0; color: #C9D8F6; }

        /* Menu aktif: tab putih menyambung ke area konten, sudut lengkung terbalik atas & bawah */
        .pm-menu a.pm-aktif { background: #F5F8FC; color: #1B2A6B; font-weight: 700; }
        .pm-menu a.pm-aktif svg { color: #13A8E0; }
        .pm-menu a.pm-aktif::before,
        .pm-menu a.pm-aktif::after {
            content: '';
            position: absolute;
            right: 0;
            height: 24px;
            width: 24px;
            background: transparent;
            pointer-events: none;
        }
        .pm-menu a.pm-aktif::before { bottom: 100%; border-bottom-right-radius: 24px; box-shadow: 10px 10px 0 10px #F5F8FC; }
        .pm-menu a.pm-aktif::after { top: 100%; border-top-right-radius: 24px; box-shadow: 10px -10px 0 10px #F5F8FC; }
        .pm-menu-bawah { margin-top: auto; padding-top: 24px; }

        /* Profil akun yang login */
        .pm-profil {
            margin: 28px 22px 8px 0; display: flex; align-items: center; gap: 12px; border-radius: 18px;
            background: rgba(255, 255, 255, .09); padding: 12px 14px; box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .12);
        }
        .pm-avatar {
            position: relative; display: flex; height: 44px; width: 44px; flex-shrink: 0; align-items: center; justify-content: center;
            border-radius: 9999px; background: linear-gradient(135deg, #13A8E0, #fff 160%); font-size: 15px; font-weight: 800; color: #14215A;
            box-shadow: 0 0 0 3px rgba(255, 255, 255, .18);
        }
        .pm-avatar::after {
            content: ''; position: absolute; right: 0; bottom: 1px; height: 11px; width: 11px; border-radius: 9999px;
            background: #34D399; box-shadow: 0 0 0 2px #1B3488;
        }
        .pm-profil-nama { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 14.5px; font-weight: 700; color: #fff; }
        .pm-profil-sub { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 1px; font-size: 12px; color: #BFD2F5; }
        .pm-menu-bawah-akun { margin-top: 0; padding-top: 4px; }
        .pm-dorong { margin-top: auto; }
        /* Desktop: menu tetap di layar saat halaman digulir, profil & Keluar selalu terlihat */
        @media (min-width: 1024px) {
            .pm-sidebar { position: sticky; top: 0; height: 100vh; overflow-y: auto; scrollbar-width: none; }
            .pm-sidebar::-webkit-scrollbar { display: none; }
        }

        /* ===== Area konten ===== */
        .pm-konten {
            position: relative;
            min-width: 0;
            flex: 1;
            margin: 16px 16px 16px 0;
            border-radius: 26px;
            background: #F5F8FC;
            padding: 26px 28px 32px;
        }
        .pm-kepala { margin-bottom: 22px; display: flex; align-items: flex-start; gap: 12px; }
        .pm-kepala-kecil { font-size: 12.5px; font-weight: 600; color: #0E8CC0; }
        .pm-kepala-judul { font-size: 26px; font-weight: 800; letter-spacing: -.01em; color: #14215A; }
        .pm-kepala-sub { margin-top: 2px; font-size: 14px; color: #64748B; }

        /* Notifikasi kecil "Disalin" */
        .pm-toast {
            position: fixed; left: 50%; bottom: 28px; z-index: 60; transform: translateX(-50%);
            display: inline-flex; align-items: center; gap: 8px; border-radius: 9999px; background: #14215A;
            padding: 10px 18px; font-size: 13.5px; font-weight: 600; color: #fff;
            box-shadow: 0 14px 30px -12px rgba(20, 33, 90, .6);
        }

        /* Tombol menu HP */
        .pm-hamburger {
            display: none; height: 44px; width: 44px; flex-shrink: 0; align-items: center; justify-content: center;
            border-radius: 12px; background: #fff; color: #1B2A6B; box-shadow: 0 4px 12px -6px rgba(20, 33, 90, .4);
        }
        .pm-tutup-menu { display: none; }
        .pm-latar-menu { display: none; }

        /* ===== Responsif ===== */
        @media (max-width: 1023px) {
            .pm-shell { margin: 0; min-height: 100vh; border-radius: 0; background: #F5F8FC; box-shadow: none; }
            .pm-konten { margin: 0; border-radius: 0; padding: 18px 16px 28px; }
            .pm-hamburger { display: inline-flex; }
            .pm-sidebar {
                position: fixed; inset: 0 auto 0 0; z-index: 50; width: 286px; overflow-y: auto;
                padding-right: 0; background: linear-gradient(165deg, #1B2A6B 0%, #1F4AA0 100%);
                transform: translateX(-100%); transition: transform .2s ease;
            }
            .pm-sidebar.pm-buka { transform: translateX(0); box-shadow: 20px 0 40px -20px rgba(5, 12, 40, .6); }
            .pm-menu a, .pm-menu button { border-radius: 16px; margin-right: 18px; width: auto; }
            .pm-menu a.pm-aktif::before, .pm-menu a.pm-aktif::after { display: none; }
            .pm-tutup-menu { display: inline-flex; margin-left: auto; height: 40px; width: 40px; align-items: center; justify-content: center; border-radius: 10px; color: #fff; }
            .pm-tutup-menu:hover { background: rgba(255, 255, 255, .1); }
            .pm-latar-menu { display: block; position: fixed; inset: 0; z-index: 40; background: rgba(10, 21, 51, .45); }
        }
        @media print {
            .pm-sidebar, .pm-hamburger, .pm-kepala { display: none !important; }
            .pm-body { background: #fff !important; }
            .pm-shell { margin: 0; background: #fff; box-shadow: none; }
            .pm-konten { margin: 0; padding: 0; background: #fff; }
        }
    </style>
</head>
<body class="pm-body print:bg-kertas" x-data="{ menuTerbuka: false, toast: false, _t: null, salin(teks) {
        const selesai = () => { this.toast = true; clearTimeout(this._t); this._t = setTimeout(() => this.toast = false, 1600); };
        if (navigator.clipboard?.writeText) { navigator.clipboard.writeText(teks).then(selesai, selesai); }
        else { const t = document.createElement('textarea'); t.value = teks; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); } catch (e) {} t.remove(); selesai(); }
    } }">
    <div class="pm-shell">
        <div class="pm-latar-menu" x-show="menuTerbuka" x-cloak x-on:click="menuTerbuka = false"></div>

        {{-- ================= SIDEBAR ================= --}}
        <aside class="pm-sidebar" :class="menuTerbuka && 'pm-buka'">
            <div class="pm-merek">
                <span class="pm-merek-logo"><img src="{{ asset('img/logo-inti.png') }}" alt="PT INTI (Persero)"></span>
                <div>
                    <p class="pm-merek-judul">Portal Mitra</p>
                    <p class="pm-merek-sub">Unit TJSL PT INTI</p>
                </div>
                <button type="button" class="pm-tutup-menu" x-on:click="menuTerbuka = false" aria-label="Tutup menu">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                </button>
            </div>

            {{-- Kartu Nomor Kontrak --}}
            <div class="pm-kartu-kontrak">
                <div class="pm-kartu-kontrak-atas">
                    <span class="pm-label-kecil">Nomor Kontrak</span>
                    <button type="button" class="pm-tombol-ikon" x-on:click="salin({{ \Illuminate\Support\Js::from((string) $pengguna->no_kontrak) }})" aria-label="Salin nomor kontrak" title="Salin nomor kontrak">
                        <svg width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" /></svg>
                    </button>
                </div>
                <p class="pm-nomor-kontrak">{{ $pengguna->no_kontrak ?? '-' }}</p>
                <div class="pm-pil-baris">
                    <span class="pm-pil pm-pil-titik {{ $warnaKolektibilitas[$kolektibilitas] ?? 'pm-pil-abu' }}">{{ $kolektibilitas ?? '-' }}</span>
                    <span class="pm-pil pm-pil-navy">{{ $kontrakSaya?->sektor ?? '-' }}</span>
                </div>
            </div>

            <p class="pm-menu-judul">MENU</p>
            <nav class="pm-menu" aria-label="Menu Portal Mitra">
                @foreach ($menu as [$label, $rute, $jalur])
                    @php $aktif = request()->routeIs($rute); @endphp
                    <a href="{{ route($rute) }}" @class(['pm-aktif' => $aktif]) @if ($aktif) aria-current="page" @endif>
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $jalur }}" /></svg>
                        {{ $label }}
                    </a>
                @endforeach
            </nav>

            @php
                $namaLogin = $kontrakSaya?->nama_mitra ?: ($pengguna->nama ?: $pengguna->username);
                $inisial = collect(preg_split('/\s+/', trim((string) $namaLogin)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->join('');
            @endphp
            <div class="pm-dorong"></div>
            <div class="pm-profil" title="Masuk sebagai {{ $namaLogin }}">
                <span class="pm-avatar" aria-hidden="true">{{ $inisial ?: 'M' }}</span>
                <div class="min-w-0">
                    <p class="pm-profil-nama">{{ $namaLogin }}</p>
                    <p class="pm-profil-sub">{{ $kontrakSaya?->nama_usaha ?: 'Mitra Binaan' }}</p>
                </div>
            </div>
            <nav class="pm-menu pm-menu-bawah pm-menu-bawah-akun" aria-label="Akun">
                <a href="{{ route('ganti-sandi') }}">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" /></svg>
                    Ganti Password
                </a>
                <form method="POST" action="{{ route('keluar') }}" data-tanpa-konfirmasi>@csrf
                    <button type="submit">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" /></svg>
                        Keluar
                    </button>
                </form>
            </nav>
        </aside>

        {{-- ================= KONTEN ================= --}}
        <main class="pm-konten">
            @unless ($tanpaKepala)
                <header class="pm-kepala print:hidden">
                    <button type="button" class="pm-hamburger" x-on:click="menuTerbuka = true" aria-label="Buka menu">
                        <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                    </button>
                    <div class="min-w-0 flex-1">
                        @if ($kecil)<p class="pm-kepala-kecil">{{ $kecil }}</p>@endif
                        <h1 class="pm-kepala-judul">{{ $judul }}</h1>
                        @if ($subjudul)<p class="pm-kepala-sub">{{ $subjudul }}</p>@endif
                    </div>
                </header>
            @else
                <button type="button" class="pm-hamburger" style="margin-bottom: 14px" x-on:click="menuTerbuka = true" aria-label="Buka menu">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                </button>
            @endunless

            <x-pesan />
            {{ $slot }}
        </main>
    </div>

    <div class="pm-toast" x-show="toast" x-cloak x-transition.opacity role="status">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
        Disalin
    </div>
    <x-konfirmasi />
</body>
</html>
