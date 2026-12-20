{{--
    Login Portal Mitra Binaan (/mitra/login) dan info Lupa Kata Sandi (/mitra/lupa-sandi).
    Halaman khusus Mitra Binaan UMKM: terang, tema gelombang, warna logo PT INTI.
    Gaya halaman ditulis di <style> di bawah, jadi tidak perlu build ulang Tailwind.
--}}
@php
    $kontak = config('tjsl.kontak');
    $lupa = ($halaman ?? 'masuk') === 'lupa';
    $galatKontrak = $errors->first('no_kontrak');
    $galatSandi = $errors->first('password');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $lupa ? 'Lupa Kata Sandi' : 'Masuk' }} · Portal Mitra Binaan TJSL PT INTI</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Font Poppins: bersih dan ramah. Bila tidak ada internet, otomatis memakai Plus Jakarta Sans bawaan aplikasi. --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .pm-halaman, .pm-halaman input, .pm-halaman button { font-family: 'Poppins', 'Plus Jakarta Sans Variable', ui-sans-serif, system-ui, sans-serif; }
        .pm-halaman {
            position: relative;
            min-height: 100vh;
            overflow-x: hidden;
            /* Latar formal: navy gelap dengan sedikit cahaya biru di sudut */
            background:
                radial-gradient(ellipse 55% 60% at 0% 12%, rgba(19, 113, 170, .55) 0%, rgba(19, 113, 170, 0) 70%),
                radial-gradient(ellipse 45% 55% at 100% 100%, rgba(30, 86, 170, .55) 0%, rgba(30, 86, 170, 0) 70%),
                linear-gradient(160deg, #182765 0%, #16215A 45%, #1A2D72 100%);
            background-attachment: fixed;
            font-family: 'Poppins', 'Plus Jakarta Sans Variable', 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            color: #14215A;
        }

        /* Gelombang latar halaman */
        .pm-latar-atas { position: absolute; inset: 0 0 auto 0; height: 260px; width: 100%; pointer-events: none; }
        .pm-latar-bawah { position: absolute; inset: auto 0 0 0; height: 46vh; min-height: 260px; width: 100%; pointer-events: none; }

        .pm-tengah {
            position: relative;
            z-index: 1;
            display: flex;
            min-height: 100vh;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 48px 20px 88px;
        }

        /* Kartu login */
        .pm-kartu {
            position: relative;
            display: flex;
            width: 100%;
            max-width: 1140px;
            min-height: 660px;
            overflow: hidden;
            border-radius: 28px;
            background: #fff;
            box-shadow: 0 40px 90px -24px rgba(5, 10, 40, .65), 0 12px 30px -14px rgba(5, 10, 40, .45);
        }

        /* Panel kiri */
        .pm-kiri {
            position: relative;
            display: none;
            width: 545px;
            flex-shrink: 0;
            overflow: hidden;
            background: linear-gradient(150deg, #1B2A6B 0%, #1D3F92 52%, #13A8E0 100%);
            color: #fff;
        }
        .pm-kiri-garis, .pm-kiri-bawah, .pm-kiri-tepi { position: absolute; pointer-events: none; }
        .pm-kiri-garis { inset: 0; width: 100%; height: 100%; }
        .pm-kiri-bawah { left: 0; right: 0; bottom: 0; width: 100%; height: 190px; }
        .pm-kiri-tepi { top: 0; right: -1px; height: 100%; width: 80px; }
        .pm-kiri-isi {
            position: relative;
            z-index: 1;
            display: flex;
            height: 100%;
            flex-direction: column;
            padding: 52px 84px 56px 56px;
        }
        .pm-logo {
            display: inline-flex;
            width: fit-content;
            align-items: center;
            border-radius: 12px;
            background: #fff;
            padding: 12px 18px;
            box-shadow: 0 8px 20px -8px rgba(10, 20, 60, .45);
        }
        .pm-logo img { height: 30px; width: auto; }
        .pm-label {
            margin-top: auto;
            font-size: 15px;
            font-weight: 600;
            letter-spacing: .2em;
            text-transform: uppercase;
            color: #9FE0FB;
        }
        .pm-judul-besar {
            margin-top: 14px;
            font-size: 31px;
            font-weight: 700;
            line-height: 1.25;
            letter-spacing: -.015em;
        }
        .pm-program { margin-top: 18px; font-size: 15px; font-weight: 500; }
        .pm-unit { margin-top: 4px; font-size: 14px; color: #BFE9FB; }
        .pm-fitur { margin-top: 30px; display: grid; gap: 14px; max-width: 340px; }
        .pm-fitur-item {
            display: flex;
            align-items: center;
            gap: 14px;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, .32);
            background: linear-gradient(90deg, rgba(255, 255, 255, .2), rgba(255, 255, 255, .1));
            padding: 13px 18px 13px 14px;
            font-size: 15px;
            font-weight: 600;
            box-shadow: 0 10px 24px -14px rgba(8, 18, 60, .65), inset 0 1px 0 rgba(255, 255, 255, .18);
            backdrop-filter: blur(4px);
        }
        .pm-fitur-ikon {
            display: flex;
            height: 40px;
            width: 40px;
            flex-shrink: 0;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            background: #fff;
            color: #1D3F92;
            box-shadow: 0 6px 14px -6px rgba(8, 18, 60, .5);
        }

        /* Panel kanan (form) */
        .pm-kanan {
            display: flex;
            flex: 1;
            align-items: center;
            justify-content: center;
            padding: 48px 28px;
        }
        .pm-form { width: 100%; max-width: 420px; }
        .pm-logo-hp { display: flex; justify-content: center; margin-bottom: 28px; }
        .pm-logo-hp img { height: 40px; width: auto; }
        .pm-label-hp { margin-bottom: 8px; text-align: center; font-size: 11px; font-weight: 700; letter-spacing: .22em; text-transform: uppercase; color: #0E8CC0; }
        .pm-judul { font-size: 28px; font-weight: 700; line-height: 1.25; letter-spacing: -.01em; color: #14215A; }
        .pm-sub { margin-top: 8px; font-size: 14px; line-height: 1.6; color: #6B7A90; }

        .pm-grup { margin-top: 22px; }
        .pm-grup + .pm-grup { margin-top: 18px; }
        .pm-grup label { display: block; margin-bottom: 8px; font-size: 14px; font-weight: 600; color: #14215A; }
        .pm-ikon-kiri {
            position: absolute;
            left: 16px;
            top: 50%;
            height: 22px;
            width: 22px;
            transform: translateY(-50%);
            color: #64748B;
            pointer-events: none;
        }
        .pm-input {
            display: block;
            height: 54px;
            width: 100%;
            border-radius: 14px;
            border: 1.5px solid #A7B4C8;
            background: #fff !important;
            padding: 0 16px 0 50px;
            font-size: 15px;
            font-weight: 500;
            color: #14215A;
            outline: none;
            transition: border-color .15s, box-shadow .15s;
        }
        .pm-input::placeholder { color: #94A3B8; font-weight: 500; }
        .pm-input:hover { border-color: #93A3BB; }
        .pm-input:focus { border: 2px solid #1B2A6B; box-shadow: 0 0 0 4px rgba(27, 42, 107, .1); }
        .pm-input.pm-sandi { padding-right: 54px; }
        .pm-input[aria-invalid='true'] { border: 2px solid #DC2626; }
        .pm-lihat {
            position: absolute;
            right: 8px;
            top: 50%;
            display: flex;
            height: 40px;
            width: 40px;
            transform: translateY(-50%);
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            color: #64748B;
        }
        .pm-lihat:hover { background: #F1F5F9; color: #1B2A6B; }

        .pm-lupa { margin-top: 12px; text-align: right; }
        .pm-tautan { font-size: 13px; font-weight: 600; color: #0E8CC0; }
        .pm-tautan:hover { text-decoration: underline; }

        .pm-tombol {
            margin-top: 26px;
            display: flex;
            height: 54px;
            width: 100%;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border-radius: 14px;
            background: linear-gradient(90deg, #1B2A6B 0%, #1F4AA0 55%, #13A8E0 100%);
            font-size: 15px;
            font-weight: 600;
            letter-spacing: .01em;
            color: #fff;
            box-shadow: 0 14px 26px -14px rgba(27, 42, 107, .7);
            transition: filter .15s, transform .15s;
        }
        .pm-tombol:hover { filter: brightness(1.07); }
        .pm-tombol:active { transform: translateY(1px); }
        .pm-tombol:disabled { opacity: .7; cursor: wait; }

        .pm-pemisah { margin: 30px 0 22px; height: 1px; background: #E8EDF4; }
        .pm-bantuan { display: flex; align-items: center; gap: 14px; font-size: 13px; line-height: 1.55; color: #6B7A90; }
        .pm-bantuan strong { color: #14215A; font-weight: 600; white-space: nowrap; }
        .pm-bantuan a:hover strong { text-decoration: underline; }
        .pm-telepon {
            display: flex;
            height: 40px;
            width: 40px;
            flex-shrink: 0;
            align-items: center;
            justify-content: center;
            border-radius: 9999px;
            background: #E3F5FD;
            color: #0E8CC0;
        }

        .pm-galat-umum {
            margin-top: 18px;
            border-radius: 12px;
            border: 1px solid #FECACA;
            background: #FEF2F2;
            padding: 12px 14px;
            font-size: 13px;
            color: #B91C1C;
        }

        /* Halaman lupa kata sandi */
        .pm-info { margin-top: 24px; display: grid; gap: 12px; }
        .pm-info-baris { display: flex; gap: 14px; border-radius: 14px; border: 1px solid #E8EDF4; padding: 14px 16px; }
        .pm-info-baris dt { font-size: 12px; font-weight: 600; color: #64748B; }
        .pm-info-baris dd { margin-top: 2px; font-size: 15px; font-weight: 600; color: #14215A; }
        .pm-langkah { margin-top: 20px; display: grid; gap: 8px; padding-left: 20px; list-style: decimal; font-size: 14px; color: #475569; }

        .pm-footer {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 22px;
            z-index: 1;
            text-align: center;
            font-size: 12.5px;
            font-weight: 500;
            color: rgba(255, 255, 255, .62);
        }

        /* Layar lebar: panel kiri tampil */
        @media (min-width: 1024px) {
            .pm-kiri { display: block; }
            .pm-logo-hp, .pm-label-hp { display: none; }
            .pm-kanan { padding: 56px 64px 56px 72px; }
        }
        /* Layar HP: kartu menjadi form penuh */
        @media (max-width: 639px) {
            .pm-tengah { padding: 20px 14px 84px; }
            .pm-kartu { min-height: auto; border-radius: 22px; }
            .pm-kanan { padding: 36px 22px; }
            .pm-judul { font-size: 26px; }
        }
    </style>
</head>
<body class="pm-halaman antialiased">
    <main class="pm-tengah">
        <div class="pm-kartu">
            {{-- PANEL KIRI --}}
            <aside class="pm-kiri" aria-hidden="true">
                {{-- Garis-garis gelombang putih samar --}}
                <svg class="pm-kiri-garis" viewBox="0 0 560 660" preserveAspectRatio="none">
                    @for ($i = 0; $i < 16; $i++)
                        <path d="M0 {{ 290 + $i * 16 }} C 93 {{ 280 + $i * 16 }}, 187 {{ 280 + $i * 16 }}, 280 {{ 290 + $i * 16 }} S 467 {{ 300 + $i * 16 }}, 560 {{ 290 + $i * 16 }}"
                              fill="none" stroke="#ffffff" stroke-opacity="{{ 0.05 + ($i % 3) * 0.015 }}" stroke-width="1.2" />
                    @endfor
                </svg>

                {{-- Gelombang cyan berlapis di bawah panel (bentuk sama dengan gelombang latar) --}}
                <svg class="pm-kiri-bawah" viewBox="0 0 560 190" preserveAspectRatio="none">
                    <path d="M0 66 C 93 56, 187 56, 280 66 S 467 76, 560 66 L560 190 L0 190 Z" fill="#13A8E0" fill-opacity=".22" />
                    <path d="M0 108 C 93 116, 187 116, 280 108 S 467 100, 560 108 L560 190 L0 190 Z" fill="#13A8E0" fill-opacity=".38" />
                    <path d="M0 146 C 93 139, 187 139, 280 146 S 467 153, 560 146 L560 190 L0 190 Z" fill="#13A8E0" fill-opacity=".7" />
                </svg>

                {{-- Tepi kanan bergelombang: pemisah dengan form --}}
                <svg class="pm-kiri-tepi" viewBox="0 0 80 660" preserveAspectRatio="none">
                    <path d="M80 0 L44 0 C 32 80, 66 170, 74 284 C 82 410, 8 450, 9 545 C 10 605, 24 640, 30 660 L80 660 Z" fill="#ffffff" />
                </svg>

                <div class="pm-kiri-isi">
                    <span class="pm-logo"><img src="{{ asset('img/logo-inti.png') }}" alt="PT INTI (Persero)"></span>

                    <p class="pm-label">Portal Mitra Binaan</p>
                    <h2 class="pm-judul-besar">Kelola pinjaman usaha Anda dengan mudah</h2>
                    <p class="pm-program">Program Pendanaan Usaha Mikro dan Kecil</p>
                    <p class="pm-unit">Unit TJSL PT INTI (Persero)</p>

                    <ul class="pm-fitur">
                        <li class="pm-fitur-item">
                            <span class="pm-fitur-ikon">
                                <svg width="21" height="21" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                            </span>
                            Jadwal &amp; sisa angsuran
                        </li>
                        <li class="pm-fitur-item">
                            <span class="pm-fitur-ikon">
                                <svg width="21" height="21" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" /></svg>
                            </span>
                            Konfirmasi pembayaran
                        </li>
                        <li class="pm-fitur-item">
                            <span class="pm-fitur-ikon">
                                <svg width="21" height="21" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" /></svg>
                            </span>
                            Kartu piutang
                        </li>
                    </ul>
                </div>
            </aside>

            {{-- PANEL KANAN --}}
            <section class="pm-kanan">
                <div class="pm-form">
                    {{-- Di layar HP panel kiri disembunyikan, jadi logo dan label tampil di atas form --}}
                    <div class="pm-logo-hp"><img src="{{ asset('img/logo-inti.png') }}" alt="PT INTI (Persero)"></div>
                    <p class="pm-label-hp">Portal Mitra Binaan</p>

                    @if (! $lupa)
                        <h1 class="pm-judul">Masuk ke Akun Mitra</h1>
                        <p class="pm-sub">Gunakan nomor kontrak dan kata sandi Anda.</p>

                        @if (session('sukses'))
                            <p class="pm-galat-umum" style="border-color:#A7F3D0;background:#ECFDF5;color:#047857" role="status">{{ session('sukses') }}</p>
                        @endif
                        @php $galatLain = collect($errors->getMessages())->except(['no_kontrak', 'password'])->flatten(); @endphp
                        @if ($galatLain->isNotEmpty())
                            <p class="pm-galat-umum" role="alert">{{ $galatLain->first() }}</p>
                        @endif

                        <form method="POST" action="{{ route('portal.login.kirim') }}" data-tanpa-konfirmasi x-data="{ lihat: false, kirim: false }" x-on:submit="kirim = true">
                            @csrf

                            <div class="pm-grup">
                                <label for="pm-kontrak">Nomor Kontrak</label>
                                <div class="relative">
                                    <svg class="pm-ikon-kiri" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                    <input id="pm-kontrak" name="no_kontrak" type="text" value="{{ old('no_kontrak') }}" required autofocus autocomplete="username"
                                           placeholder="Contoh: PK5089" class="pm-input" @if ($galatKontrak) aria-invalid="true" @endif>
                                </div>
                                @if ($galatKontrak)<p class="pesan-galat" data-galat-server>{{ $galatKontrak }}</p>@endif
                            </div>

                            <div class="pm-grup">
                                <label for="pm-sandi">Kata Sandi</label>
                                <div class="relative">
                                    <svg class="pm-ikon-kiri" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                                    <input id="pm-sandi" name="password" :type="lihat ? 'text' : 'password'" type="password" required autocomplete="current-password"
                                           placeholder="Masukkan kata sandi" class="pm-input pm-sandi" @if ($galatSandi) aria-invalid="true" @endif>
                                    <button type="button" class="pm-lihat" x-on:click="lihat = !lihat" :aria-label="lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" aria-label="Tampilkan kata sandi">
                                        <svg x-show="!lihat" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                                        <svg x-show="lihat" x-cloak width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" /></svg>
                                    </button>
                                </div>
                                @if ($galatSandi)<p class="pesan-galat" data-galat-server>{{ $galatSandi }}</p>@endif
                            </div>

                            <div class="pm-lupa"><a href="{{ route('portal.lupa') }}" class="pm-tautan">Lupa kata sandi?</a></div>

                            <button type="submit" class="pm-tombol" x-bind:disabled="kirim">
                                Masuk
                                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                            </button>
                        </form>
                    @else
                        <h1 class="pm-judul">Lupa kata sandi?</h1>
                        <p class="pm-sub">Demi keamanan, kata sandi tidak dapat diatur ulang secara otomatis. Hubungi Unit TJSL PT INTI untuk mendapatkan kata sandi sementara.</p>

                        <dl class="pm-info">
                            <div class="pm-info-baris">
                                <span class="pm-telepon"><svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" /></svg></span>
                                <div><dt>Telepon / WhatsApp</dt><dd>{{ $kontak['telepon'] }}</dd></div>
                            </div>
                            <div class="pm-info-baris">
                                <span class="pm-telepon"><svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" /></svg></span>
                                <div><dt>Email</dt><dd>{{ $kontak['email'] }}</dd></div>
                            </div>
                            <div class="pm-info-baris">
                                <span class="pm-telepon"><svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg></span>
                                <div><dt>Kantor · {{ $kontak['jam'] }}</dt><dd>{{ $kontak['alamat'] }}</dd></div>
                            </div>
                        </dl>

                        <ol class="pm-langkah">
                            <li>Sebutkan nama dan <strong>nomor kontrak</strong> Anda.</li>
                            <li>Petugas akan membuatkan kata sandi sementara.</li>
                            <li>Masuk dengan kata sandi sementara, lalu buat kata sandi baru Anda sendiri.</li>
                        </ol>

                        <a href="{{ route('portal.login') }}" class="pm-tombol" style="text-decoration:none">
                            <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
                            Kembali ke halaman masuk
                        </a>
                    @endif

                    <div class="pm-pemisah"></div>
                    <a href="{{ route('portal.lupa') }}" class="pm-bantuan">
                        <span class="pm-telepon">
                            <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" /></svg>
                        </span>
                        <span>Belum punya akun atau ada kendala? Hubungi <strong>Unit TJSL PT INTI</strong></span>
                    </a>
                </div>
            </section>
        </div>
    </main>

    <p class="pm-footer">© {{ now()->year }} Unit TJSL PT INTI (Persero) · Bandung</p>

    @if ($errors->any())
        <script>window.galatServer = {{ \Illuminate\Support\Js::from($errors->getMessages()) }};</script>
    @endif
</body>
</html>
