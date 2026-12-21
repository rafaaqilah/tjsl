@props(['judul', 'subjudul' => null])
{{--
    Tata letak Unit TJSL, disamakan dengan gaya Portal Mitra:
    latar navy -> biru bergradasi, sidebar polos di kiri, area konten terang bersudut membulat
    di kanan. Menu aktif berupa tab yang menyambung ke area konten (sudut lengkung terbalik).
    Gaya ditulis di <style> di bawah (awalan tj-), jadi tidak perlu build ulang Tailwind.
--}}
@php
    $pengguna = auth()->user();
    $menu = \App\Support\Fungsi::menu($pengguna);
    $ikonKelompok = ['Master Data' => 'daftar', 'Transaksi' => 'uang', 'Laporan' => 'rekap', 'Kritik & Saran' => 'pesan', 'Utama' => 'beranda'];
    $inisial = collect(preg_split('/\s+/', trim((string) $pengguna->nama)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->join('');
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
    <style>
        :root { --tj-konten: #E9EDF3; }
        .tj-body { min-height: 100vh; background: linear-gradient(165deg, #1B2A6B 0%, #1F4AA0 100%) fixed; }
        .tj-shell { display: flex; min-height: 100vh; }

        /* ===== Sidebar ===== */
        .tj-sidebar { display: flex; width: 244px; flex-shrink: 0; flex-direction: column; padding: 22px 0 18px 14px; color: #fff; }
        .tj-merek { display: flex; align-items: center; gap: 8px; padding-right: 14px; }
        .tj-merek-kartu { display: flex; flex: 1; min-width: 0; align-items: center; gap: 12px; border-radius: 14px; background: #fff; padding: 10px 14px; box-shadow: 0 10px 24px -14px rgba(5, 12, 40, .6); }
        .tj-merek-kartu img { height: 20px; width: auto; flex-shrink: 0; }
        .tj-merek-garis { height: 28px; width: 1px; flex-shrink: 0; background: #E2E8F0; }
        .tj-merek-judul { font-size: 15px; font-weight: 800; line-height: 1.15; letter-spacing: -.01em; color: #1B2A6B; }
        .tj-merek-sub { margin-top: 1px; font-size: 11px; font-weight: 600; letter-spacing: .04em; color: #C8102E; }
        .tj-menu-judul { margin: 22px 0 6px 12px; font-size: 11.5px; font-weight: 700; letter-spacing: .16em; color: #9DB3E3; }

        .tj-menu { display: grid; gap: 2px; }
        .tj-tautan {
            position: relative; display: flex; width: calc(100% - 14px); min-height: 42px; align-items: center; gap: 10px;
            border-radius: 12px; padding: 0 12px 0 12px; font-size: 14px; font-weight: 500; color: #E4ECFB;
            text-align: left; transition: background .15s, color .15s;
        }
        .tj-tautan:hover { background: rgba(255, 255, 255, .08); color: #fff; }
        .tj-tautan svg { height: 19px; width: 19px; flex-shrink: 0; color: #C9D8F6; }
        .tj-tautan.tj-kelompok-aktif { color: #fff; font-weight: 700; }
        .tj-tautan.tj-kelompok-aktif svg { color: #7DD3FC; }
        .tj-sub .tj-tautan { min-height: 36px; padding-left: 38px; font-size: 13.5px; white-space: nowrap; color: #C9D6F2; }

        /* Menu aktif: kotak terang membulat di dalam sidebar */
        .tj-tautan.tj-aktif { background: #FFFFFF; color: #1B2A6B; font-weight: 700; box-shadow: 0 6px 16px -8px rgba(5, 12, 40, .45); }
        .tj-tautan.tj-aktif svg { color: #13A8E0; }
        .tj-tautan.tj-aktif:hover { background: #FFFFFF; color: #1B2A6B; }

        .tj-lencana { display: inline-flex; min-width: 22px; height: 22px; align-items: center; justify-content: center; border-radius: 999px; background: #E11D48; padding: 0 7px; font-size: 11.5px; font-weight: 700; color: #fff; }
        .tj-panah { height: 16px !important; width: 16px !important; transition: transform .15s; }

        /* Profil di bawah sidebar */
        .tj-dorong { margin-top: auto; }
        .tj-akun { margin: 18px 14px 0 0; padding-top: 12px; border-top: 1px solid rgba(255, 255, 255, .12); }
        .tj-akun .tj-tautan { width: 100%; }
        .tj-profil {
            margin: 18px 14px 4px 0; display: flex; align-items: center; gap: 10px; border-radius: 16px;
            background: rgba(255, 255, 255, .09); padding: 10px 12px; box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .12);
        }
        .tj-avatar {
            position: relative; display: flex; height: 36px; width: 36px; flex-shrink: 0; align-items: center; justify-content: center;
            border-radius: 9999px; background: linear-gradient(135deg, #13A8E0, #fff 160%); font-size: 13px; font-weight: 800; color: #14215A;
            box-shadow: 0 0 0 3px rgba(255, 255, 255, .18);
        }
        .tj-avatar::after { content: ''; position: absolute; right: 0; bottom: 1px; height: 11px; width: 11px; border-radius: 9999px; background: #34D399; box-shadow: 0 0 0 2px #1B3488; }
        .tj-profil-nama { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 13px; font-weight: 700; color: #fff; }
        .tj-profil-sub { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 1px; font-size: 11px; color: #BFD2F5; }

        @media (min-width: 1024px) {
            .tj-sidebar { position: sticky; top: 0; height: 100vh; overflow-y: auto; scrollbar-width: none; }
            .tj-sidebar::-webkit-scrollbar { display: none; }
        }

        /* ===== Area konten ===== */
        .tj-konten { position: relative; min-width: 0; flex: 1; margin: 14px 14px 14px 0; border-radius: 26px; background: var(--tj-konten); }
        .tj-kepala { display: flex; align-items: center; gap: 12px; padding: 22px 32px 6px; }
        .tj-kepala-judul { font-size: 24px; font-weight: 800; letter-spacing: -.01em; color: #14215A; }
        .tj-kepala-sub { margin-top: 2px; font-size: 14px; color: #64748B; }
        .tj-ikon-kepala { position: relative; display: inline-flex; height: 44px; width: 44px; flex-shrink: 0; align-items: center; justify-content: center; border-radius: 12px; background: #F7F9FC; color: #1B2A6B; box-shadow: 0 1px 2px rgba(15, 23, 42, .06), inset 0 0 0 1px #E2E8F0; }
        .tj-ikon-kepala:hover { background: #fff; }
        .tj-ikon-kepala .tj-lencana { position: absolute; top: -6px; right: -6px; min-width: 20px; height: 20px; font-size: 11px; }
        .tj-hamburger { display: none; }
        .tj-tutup { display: none; }
        .tj-latar-menu { display: none; }

        /* ===== Layar kecil ===== */
        @media (max-width: 1023px) {
            .tj-konten { margin: 0; border-radius: 0; min-height: 100vh; }
            .tj-kepala { padding: 16px 16px 4px; }
            .tj-hamburger { display: inline-flex; }
            .tj-sidebar {
                position: fixed; inset: 0 auto 0 0; z-index: 50; width: 260px; overflow-y: auto;
                background: linear-gradient(165deg, #1B2A6B 0%, #1F4AA0 100%);
                transform: translateX(-100%); transition: transform .2s ease;
            }
            .tj-sidebar.tj-buka { transform: translateX(0); box-shadow: 20px 0 40px -20px rgba(5, 12, 40, .6); }
            .tj-tutup { display: inline-flex; margin-left: auto; height: 40px; width: 40px; align-items: center; justify-content: center; border-radius: 10px; color: #fff; }
            .tj-tutup:hover { background: rgba(255, 255, 255, .1); }
            .tj-latar-menu { display: block; position: fixed; inset: 0; z-index: 40; background: rgba(10, 21, 51, .45); }
        }
        @media print {
            .tj-sidebar, .tj-kepala, .tj-kaki { display: none !important; }
            .tj-body { background: #fff !important; }
            .tj-konten { margin: 0; border-radius: 0; background: #fff; }
        }
    </style>
</head>
<body class="tj-body font-sans print:bg-kertas"
      x-data="badgeTjsl('{{ route('badge') }}', {{ (int) config('tjsl.polling_detik') }})" x-init="mulai()">
    <div class="tj-shell">
        <div class="tj-latar-menu" x-show="menuTerbuka" x-cloak x-on:click="menuTerbuka = false"></div>

        {{-- ================= SIDEBAR ================= --}}
        <aside class="tj-sidebar print:hidden" :class="menuTerbuka && 'tj-buka'">
            <div class="tj-merek">
                <div class="tj-merek-kartu">
                    <img src="{{ asset('img/logo-inti.png') }}" alt="PT INTI (Persero)">
                    <span class="tj-merek-garis"></span>
                    <div class="min-w-0">
                        <p class="tj-merek-judul">SI TJSL</p>
                        <p class="tj-merek-sub">Program PUMK</p>
                    </div>
                </div>
                <button type="button" class="tj-tutup" x-on:click="menuTerbuka = false" aria-label="Tutup menu">
                    <x-ikon nama="tutup" />
                </button>
            </div>

            <p class="tj-menu-judul">MENU</p>
            <nav class="tj-menu" aria-label="Menu utama">
                @foreach ($menu as $judulKelompok => $daftarItem)
                    @php
                        $ruteKelompok = array_column($daftarItem, 1);
                        $adaAktif = collect($ruteKelompok)->contains(fn ($r) => request()->routeIs($r, $r.'.*'));
                        $kunciBadge = \Illuminate\Support\Js::from($ruteKelompok);
                    @endphp
                    @if (count($daftarItem) === 1)
                        {{-- Kelompok berisi satu menu langsung tampil sebagai tautan --}}
                        @php [$label, $rute, $ikon] = $daftarItem[0]; @endphp
                        <a href="{{ route($rute) }}" @class(['tj-tautan', 'tj-aktif' => $adaAktif]) @if ($adaAktif) aria-current="page" @endif>
                            <x-ikon :nama="$ikon" />
                            <span class="flex-1">{{ $label }}</span>
                            <span x-cloak x-show="(angka['{{ $rute }}'] ?? 0) > 0" x-text="angka['{{ $rute }}']" class="tj-lencana"></span>
                        </a>
                    @else
                        <div x-data="{ buka: {{ $adaAktif ? 'true' : 'false' }} }">
                            <button type="button" x-on:click="buka = !buka" :aria-expanded="buka" @class(['tj-tautan', 'tj-kelompok-aktif' => $adaAktif])>
                                <x-ikon :nama="$ikonKelompok[$judulKelompok] ?? 'daftar'" />
                                <span class="flex-1">{{ $judulKelompok }}</span>
                                <span x-cloak x-show="!buka && {{ $kunciBadge }}.reduce((t, r) => t + (angka[r] ?? 0), 0) > 0"
                                      x-text="{{ $kunciBadge }}.reduce((t, r) => t + (angka[r] ?? 0), 0)" class="tj-lencana"></span>
                                <svg class="tj-panah" :style="buka && 'transform: rotate(180deg)'" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                            </button>
                            <div x-show="buka" x-collapse @if (! $adaAktif) x-cloak @endif class="tj-sub tj-menu">
                                @foreach ($daftarItem as [$label, $rute, $ikon])
                                    @php $aktif = request()->routeIs($rute, $rute.'.*') && ! ($rute === 'laporan' && ! request()->routeIs('laporan')); @endphp
                                    <a href="{{ route($rute) }}" @class(['tj-tautan', 'tj-aktif' => $aktif]) @if ($aktif) aria-current="page" @endif>
                                        <span class="flex-1">{{ $label }}</span>
                                        <span x-cloak x-show="(angka['{{ $rute }}'] ?? 0) > 0" x-text="angka['{{ $rute }}']" class="tj-lencana"></span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </nav>

            <div class="tj-dorong"></div>
            <nav class="tj-menu tj-akun" aria-label="Akun">
                <a href="{{ route('ganti-sandi') }}" class="tj-tautan">
                    <x-ikon nama="kunci" />
                    <span>Ganti Password</span>
                </a>
                <form method="POST" action="{{ route('keluar') }}" data-tanpa-konfirmasi>@csrf
                    <button type="submit" class="tj-tautan">
                        <x-ikon nama="keluar" />
                        <span>Keluar</span>
                    </button>
                </form>
            </nav>
        </aside>

        {{-- ================= KONTEN ================= --}}
        <div class="tj-konten">
            <header class="tj-kepala print:hidden">
                <button type="button" class="tj-ikon-kepala tj-hamburger" x-on:click="menuTerbuka = true" aria-label="Buka menu">
                    <x-ikon nama="menu" kelas="h-6 w-6" />
                </button>
                <div class="min-w-0 flex-1">
                    <h1 class="tj-kepala-judul truncate">{{ $judul }}</h1>
                    @if ($subjudul)<p class="tj-kepala-sub truncate">{{ $subjudul }}</p>@endif
                </div>
                @unless ($pengguna->punyaPeran(\App\Models\User::MANAGER))
                    <a href="{{ route('dashboard') }}" class="tj-ikon-kepala" aria-label="Pekerjaan menunggu" title="Pekerjaan menunggu">
                        <x-ikon nama="lonceng" kelas="h-6 w-6" />
                        <span x-cloak x-show="(angka.total ?? 0) > 0" x-text="angka.total" class="tj-lencana"></span>
                    </a>
                @endunless
            </header>

            <main class="px-4 py-6 sm:px-8 sm:py-6 print:p-0">
                <x-pesan />
                {{ $slot }}
            </main>

            <footer class="tj-kaki px-4 pb-8 text-xs text-slate-400 sm:px-8">SI TJSL · Unit TJSL PT INTI (Persero) · Program PUMK</footer>
        </div>
    </div>
    <x-konfirmasi />
</body>
</html>
