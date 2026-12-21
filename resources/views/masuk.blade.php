{{--
    Login petugas Unit TJSL (/masuk) dan ganti kata sandi.
    Tampilan formal warna PT INTI: latar navy berpola titik samar dengan garis lengkung cyan dan merah, kartu putih, tanpa animasi.
    Gaya ditulis di <style> (awalan lg-), jadi tidak perlu build ulang Tailwind.
--}}
@php
    $galatUser = $errors->first('username');
    $galatSandi = $errors->first('password');
    $modul = [
        ['dokumen', 'Proposal, survei, dan kontrak', 'Seleksi calon Mitra Binaan sampai kontrak ditandatangani'],
        ['uang', 'Penyaluran dan cicilan', 'Jurnal otomatis dan kartu piutang langsung terbarui'],
        ['grafik', 'Kolektibilitas dan penagihan', 'Pantau tunggakan dan terbitkan surat tagih'],
        ['rekap', 'Laporan keuangan', 'Posisi keuangan, aktivitas, arus kas, dan CALK'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $halaman === 'masuk' ? 'Masuk' : 'Ganti Kata Sandi' }} · SI TJSL PT INTI</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .lg-halaman { position: relative; min-height: 100vh; overflow: hidden; background: linear-gradient(160deg, #1F3178 0%, #1B2A6B 45%, #152259 100%); color: #14215A; }
        /* Latar formal: pola titik navy sangat samar dan bidang lengkung halus di sudut */
        .lg-pola { position: absolute; inset: 0; pointer-events: none; opacity: .5;
            background-image: radial-gradient(rgba(255, 255, 255, .10) 1px, transparent 1px); background-size: 24px 24px; }
        .lg-bidang { position: absolute; border-radius: 9999px; pointer-events: none; }
        .lg-b1 { width: 760px; height: 760px; right: -280px; top: -360px; background: rgba(255, 255, 255, .045); }
        .lg-b2 { width: 560px; height: 560px; left: -240px; bottom: -300px; background: rgba(255, 255, 255, .04); }
        .lg-b3 { width: 760px; height: 760px; right: -280px; top: -360px; border: 1px solid rgba(19, 168, 224, .35); transform: scale(1.18); }
        .lg-b4 { width: 560px; height: 560px; left: -240px; bottom: -300px; border: 1px solid rgba(200, 16, 46, .30); transform: scale(1.2); }
        .lg-tengah { position: relative; z-index: 1; display: flex; min-height: 100vh; align-items: center; justify-content: center; padding: 48px 16px; }

        .lg-kartu {
            width: 100%; max-width: 420px; overflow: hidden; border-radius: 14px; background: #FFFFFF; padding: 44px 40px 38px;
            border-top: 4px solid #13A8E0;
            box-shadow: 0 34px 70px -28px rgba(3, 8, 30, .7), 0 0 0 1px rgba(255, 255, 255, .06);
        }
        .lg-logo { display: flex; justify-content: center; }
        .lg-logo img { height: 46px; width: auto; }
        .lg-judul { margin-top: 22px; text-align: center; font-size: 22px; font-weight: 700; letter-spacing: -.01em; color: #1B2A6B; }
        .lg-pemisah { margin: 20px 0 24px; height: 1px; background: #E2E8F0; }

        .lg-grup + .lg-grup { margin-top: 18px; }
        .lg-grup label { display: block; margin-bottom: 6px; font-size: 13.5px; font-weight: 600; color: #334155; }
        .lg-isian-bungkus { position: relative; }
        .lg-isian-ikon { position: absolute; left: 13px; top: 50%; height: 18px; width: 18px; transform: translateY(-50%); color: #94A3B8; pointer-events: none; }
        .lg-isian {
            display: block; height: 46px; width: 100%; border: 1px solid #CBD5E1; border-radius: 8px; background: #FFFFFF;
            padding: 0 12px 0 40px; font-size: 14.5px; color: #0F172A; transition: border-color .15s, box-shadow .15s;
        }
        .lg-isian::placeholder { color: #94A3B8; }
        .lg-isian:focus { outline: none; border-color: #1B2A6B; box-shadow: 0 0 0 3px rgba(27, 42, 107, .12); }
        .lg-isian.lg-sandi { padding-right: 46px; }
        .lg-lihat { position: absolute; right: 4px; top: 50%; display: flex; height: 38px; width: 38px; transform: translateY(-50%); align-items: center; justify-content: center; border-radius: 6px; color: #64748B; }
        .lg-lihat:hover { color: #1B2A6B; background: #F1F5F9; }

        .lg-baris { margin-top: 16px; display: flex; align-items: center; font-size: 13.5px; color: #475569; }
        .lg-baris input { height: 16px; width: 16px; border-radius: 4px; accent-color: #1B2A6B; }
        .lg-tombol {
            margin-top: 24px; display: flex; height: 46px; width: 100%; align-items: center; justify-content: center;
            border-radius: 8px; background: #1B2A6B; font-size: 15px; font-weight: 600; letter-spacing: .01em; color: #fff; transition: background .15s;
        }
        .lg-tombol:hover { background: #22358A; }
        .lg-tombol:disabled { opacity: .7; cursor: wait; }
        .lg-tombol svg { display: none; }
        .lg-tombol-hantu { margin-top: 8px; display: flex; height: 42px; width: 100%; align-items: center; justify-content: center; border-radius: 8px; font-size: 14px; font-weight: 600; color: #1B2A6B; }
        .lg-tombol-hantu:hover { background: #F1F5F9; }

        @media (max-width: 480px) { .lg-kartu { padding: 32px 22px 28px; } }
    </style>
</head>
<body class="font-sans antialiased">
    <div class="lg-halaman">
        <div class="lg-pola" aria-hidden="true"></div>
        <span class="lg-bidang lg-b1" aria-hidden="true"></span>
        <span class="lg-bidang lg-b3" aria-hidden="true"></span>
        <span class="lg-bidang lg-b2" aria-hidden="true"></span>
        <span class="lg-bidang lg-b4" aria-hidden="true"></span>
        <div class="lg-tengah">
            <main class="lg-kartu">
                <div class="lg-logo"><img src="{{ asset('img/logo-inti.png') }}" alt="PT INTI (Persero)"></div>
                <h1 class="lg-judul">{{ $halaman === 'masuk' ? 'Sistem Informasi TJSL' : 'Ganti Kata Sandi' }}</h1>
                <div class="lg-pemisah"></div>

                @if ($halaman === 'masuk')
                    {{-- Pesan dari sesi (mis. akun nonaktif, sudah keluar). Kesalahan isian tampil di bawah field. --}}
                    <div>
                        @foreach (['sukses' => ['#ECFDF5', '#047857', '#A7F3D0'], 'peringatan' => ['#FFFBEB', '#92400E', '#FDE68A'], 'galat' => ['#FEF2F2', '#B91C1C', '#FECACA']] as $kunci => [$latar, $teks, $garis])
                            @if (session($kunci))
                                <p class="mb-5 rounded-xl px-4 py-3 text-sm" style="background: {{ $latar }}; color: {{ $teks }}; box-shadow: inset 0 0 0 1px {{ $garis }}" role="status">{{ session($kunci) }}</p>
                            @endif
                        @endforeach
                    </div>

                    <form method="POST" action="{{ route('masuk') }}" data-tanpa-konfirmasi x-data="{ kirim: false, lihat: false }" x-on:submit="kirim = true">
                        @csrf
                        <div class="lg-grup" style="margin-top: 0">
                            <label for="f-username">Username</label>
                            <div class="lg-isian-bungkus">
                                <x-ikon nama="pengguna" kelas="lg-isian-ikon" />
                                <input id="f-username" name="username" type="text" value="{{ old('username') }}" required autofocus autocomplete="username"
                                       placeholder="Masukkan username" class="lg-isian" @if ($galatUser) aria-invalid="true" @endif>
                            </div>
                            @if ($galatUser)<p class="pesan-galat" data-galat-server>{{ $galatUser }}</p>@endif
                        </div>
                        <div class="lg-grup">
                            <label for="f-password">Kata sandi</label>
                            <div class="lg-isian-bungkus">
                                <x-ikon nama="kunci" kelas="lg-isian-ikon" />
                                <input id="f-password" name="password" :type="lihat ? 'text' : 'password'" type="password" required autocomplete="current-password"
                                       placeholder="Masukkan kata sandi" class="lg-isian lg-sandi" @if ($galatSandi) aria-invalid="true" @endif>
                                <button type="button" class="lg-lihat" x-on:click="lihat = !lihat" :aria-label="lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" aria-label="Tampilkan kata sandi"><x-ikon nama="mata" /></button>
                            </div>
                            @if ($galatSandi)<p class="pesan-galat" data-galat-server>{{ $galatSandi }}</p>@endif
                        </div>
                        <div class="lg-baris">
                            <label class="flex items-center" style="gap: 8px"><input type="checkbox" name="ingat" value="1"> Ingat saya</label>
                        </div>
                        <button type="submit" class="lg-tombol" x-bind:disabled="kirim">
                            <span x-text="kirim ? 'Memproses…' : 'Masuk'">Masuk</span>
                            <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                        </button>
                    </form>

                @else

                    <x-pesan />

                    <form method="POST" action="{{ route('ganti-sandi.simpan') }}" data-judul="Ganti kata sandi?" data-konfirmasi="Kata sandi baru akan dipakai untuk masuk berikutnya." class="space-y-4">
                        @csrf @method('PUT')
                        <x-field name="password_lama" label="Kata sandi lama" jenis="password" wajib autocomplete="current-password" />
                        <x-field name="password" label="Kata sandi baru" jenis="password" wajib autocomplete="new-password" />
                        <x-field name="password_confirmation" label="Ulangi kata sandi baru" jenis="password" wajib autocomplete="new-password" />
                        <button type="submit" class="lg-tombol">Simpan kata sandi</button>
                    </form>
                    <form method="POST" action="{{ route('keluar') }}" data-tanpa-konfirmasi>@csrf<button type="submit" class="lg-tombol-hantu">Keluar</button></form>
                @endif
            </main>
        </div>
    </div>
    <x-konfirmasi />
</body>
</html>
