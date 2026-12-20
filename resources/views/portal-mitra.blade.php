@php
    use App\Support\Fungsi as F;
    $p = $kartu['posisi'];
    $berikut = $kartu['berikutnya'];
    $va = $kontrak->no_briva ?? '–';
    $vaTampil = trim(chunk_split(preg_replace('/\D/', '', (string) $kontrak->no_briva), 4, ' ')) ?: '–';
    $konfirmasiTerakhir = $konfirmasi->first();
    $statusWarna = ['Lunas' => 'Lunas', 'Sebagian' => 'Kurang Lancar', 'Tertunggak' => 'Macet', 'Jatuh tempo berikutnya' => 'Menunggu'];
    $statusKonfirmasi = ['Menunggu' => 'Menunggu verifikasi', 'Diterima' => 'Terverifikasi', 'Ditolak' => 'Ditolak'];
@endphp

@if ($halaman === 'beranda')
@php
    // ---------- Data Beranda: semua dari controller (Fungsi::kartuPiutang + ringkasan) ----------
    $jadwal = $kartu['jadwal'];
    $tenor = (int) $kontrak->lama_bulan;
    $sisaHari = $ringkasan['sisa_hari'];
    $menungguKe = $ringkasan['menunggu_ke'];
    $persen = $ringkasan['persen_angsuran'];
    $a1 = $jadwal[0] ?? null;
    $mulai = $kontrak->mulai_cicil ? \Illuminate\Support\Carbon::parse($kontrak->mulai_cicil) : null;

    // Status pill jadwal: Lunas, Menunggu Verifikasi, Terlambat, Belum Jatuh Tempo
    $statusJadwal = function (array $a) use ($menungguKe, $p) {
        if (! $p['disalurkan']) return ['Belum Disalurkan', 'pm-pil-abu'];
        if ($a['status'] === 'Lunas') return ['Lunas', 'pm-pil-hijau'];
        if (in_array((int) $a['ke'], $menungguKe, true)) return ['Menunggu Verifikasi', 'pm-pil-biru'];
        if (in_array($a['status'], ['Tertunggak', 'Sebagian'], true)) return ['Terlambat', 'pm-pil-merah'];
        return ['Belum Jatuh Tempo', 'pm-pil-abu'];
    };

    // 5 baris terdekat: mulai 3 angsuran sebelum angsuran yang belum lunas
    $indeks = collect($jadwal)->search(fn ($a) => $a['status'] !== 'Lunas');
    $indeks = $indeks === false ? max(0, count($jadwal) - 5) : max(0, $indeks - 3);
    $potongan = array_slice($jadwal, $indeks, 5);

    // Cincin progres
    $keliling = 2 * M_PI * 52;
    $isiCincin = $keliling * min(100, $persen) / 100;

    // Pemberitahuan (lonceng): dari konfirmasi dan tanggapan kritik & saran yang sudah ada
    $pemberitahuan = collect()
        ->merge($konfirmasi->take(3)->map(fn ($k) => [
            'waktu' => $k->updated_at,
            'judul' => 'Konfirmasi angsuran ke-'.($k->angsuran_ke ?? '-').' '.mb_strtolower($statusKonfirmasi[$k->status] ?? $k->status),
            'isi' => F::rupiah($k->jumlah).($k->status === 'Ditolak' && $k->alasan_tolak ? ' · '.$k->alasan_tolak : ''),
            'penting' => $k->status === 'Ditolak',
            'tautan' => route('portal.konfirmasi'),
        ]))
        ->merge($kritik->where('status', 'Ditanggapi')->take(2)->map(fn ($k) => [
            'waktu' => $k->updated_at,
            'judul' => 'Kritik & saran Anda sudah ditanggapi',
            'isi' => \Illuminate\Support\Str::limit((string) $k->tanggapan, 70),
            'penting' => false,
            'tautan' => route('portal.kritik'),
        ]))
        ->sortByDesc('waktu')->values();
    $adaPenting = $pemberitahuan->contains('penting', true) || $p['tunggakan'] > 0;
@endphp
<x-layouts.mitra judul="Beranda" :kolektibilitas="$p['kolektibilitas']" :tanpa-kepala="true">
    <style>
        .pb-banner {
            position: relative; z-index: 2; min-height: 218px; border-radius: 24px;
            background: linear-gradient(100deg, #1B2A6B 0%, #1F4AA0 55%, #13A8E0 120%);
            padding: 26px 28px; color: #fff;
            box-shadow: 0 20px 40px -24px rgba(27, 42, 107, .7);
        }
        .pb-hias { position: absolute; inset: 0; overflow: hidden; border-radius: 24px; pointer-events: none; }
        .pb-bulat { position: absolute; border-radius: 9999px; pointer-events: none; }
        .pb-isi { position: relative; display: flex; min-height: 166px; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 18px; }
        .pb-tanggal {
            display: inline-flex; align-items: center; gap: 8px; border-radius: 9999px; background: rgba(255, 255, 255, .14);
            padding: 6px 14px; font-size: 13px; font-weight: 600; color: #fff;
        }
        .pb-sapa { margin-top: 18px; font-size: 18px; font-weight: 600; color: #CFEFFD; }
        .pb-nama { margin-top: 2px; font-size: 40px; font-weight: 800; line-height: 1.1; letter-spacing: -.02em; }
        .pb-label {
            display: inline-flex; align-items: center; gap: 7px; border-radius: 10px; border: 1px solid rgba(255, 255, 255, .28);
            background: rgba(255, 255, 255, .1); padding: 6px 12px; font-size: 13px; font-weight: 600;
        }
        .pb-lonceng {
            position: absolute; top: 0; right: 0; display: flex; height: 46px; width: 46px; align-items: center; justify-content: center;
            border-radius: 14px; background: rgba(255, 255, 255, .16); color: #fff; transition: background .15s;
        }
        .pb-lonceng:hover { background: rgba(255, 255, 255, .26); }
        .pb-lonceng-titik { position: absolute; top: 10px; right: 11px; height: 9px; width: 9px; border-radius: 9999px; background: #EF4444; box-shadow: 0 0 0 2px #2A57B0; }
        .pb-notif {
            position: absolute; top: 54px; right: 0; z-index: 30; width: min(340px, 80vw); border-radius: 18px; background: #fff;
            padding: 8px; color: #14215A; box-shadow: 0 24px 50px -20px rgba(20, 33, 90, .5);
        }
        .pb-notif a { display: block; border-radius: 12px; padding: 10px 12px; }
        .pb-notif a:hover { background: #F5F8FC; }
        .pb-va {
            display: flex; align-items: center; gap: 14px; border-radius: 18px; border: 1px solid rgba(255, 255, 255, .3);
            background: rgba(255, 255, 255, .14); padding: 12px 12px 12px 12px; backdrop-filter: blur(6px);
        }
        .pb-va-ikon { display: flex; height: 48px; width: 48px; flex-shrink: 0; align-items: center; justify-content: center; border-radius: 13px; background: #fff; color: #1B2A6B; }
        .pb-va-nomor { font-size: 22px; font-weight: 800; letter-spacing: .04em; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .pb-salin {
            display: inline-flex; align-items: center; gap: 6px; border-radius: 10px; background: #fff; padding: 8px 12px;
            font-size: 13px; font-weight: 700; color: #1B2A6B;
        }
        .pb-salin:hover { background: #EEF4FF; }

        .pb-grid3 { margin-top: 20px; display: grid; gap: 18px; grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .pb-grid2 { margin-top: 18px; display: grid; gap: 18px; grid-template-columns: minmax(0, 62fr) minmax(0, 38fr); }
        .pb-kartu { border-radius: 22px; background: #fff; padding: 20px 22px; box-shadow: 0 10px 30px -18px rgba(27, 42, 107, .28); }
        .pb-kartu-kepala { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
        .pb-kartu-judul { font-size: 17px; font-weight: 700; color: #14215A; }
        .pb-redup { font-size: 12.5px; color: #8391A7; }
        .pb-uang { font-weight: 800; color: #14215A; font-variant-numeric: tabular-nums; }

        .pb-hari {
            display: flex; height: 112px; width: 112px; flex-shrink: 0; flex-direction: column; align-items: center; justify-content: center;
            border-radius: 20px; background: linear-gradient(160deg, #FFF4D6, #FDE7B0); color: #B45309;
        }
        .pb-hari-angka { font-size: 40px; font-weight: 800; line-height: 1; }
        .pb-hari-teks { margin-top: 4px; font-size: 13px; font-weight: 700; }
        .pb-hari.pb-telat { background: linear-gradient(160deg, #FEE2E2, #FECACA); color: #B91C1C; }
        .pb-tombol-gradasi {
            display: flex; min-height: 50px; flex: 1; align-items: center; justify-content: center; gap: 9px; border-radius: 14px;
            background: linear-gradient(90deg, #1B2A6B, #1F4AA0 60%, #1A8BCF); font-size: 14.5px; font-weight: 700; color: #fff;
            box-shadow: 0 12px 22px -14px rgba(27, 42, 107, .8);
        }
        .pb-tombol-gradasi:hover { filter: brightness(1.07); }
        .pb-tombol-garis {
            display: flex; height: 50px; width: 50px; flex-shrink: 0; align-items: center; justify-content: center; border-radius: 14px;
            border: 1.5px solid #DCE3EE; color: #1B2A6B;
        }
        .pb-tombol-garis:hover { background: #F5F8FC; }

        .pb-legenda { display: grid; gap: 12px; }
        .pb-legenda-titik { display: inline-block; height: 10px; width: 10px; border-radius: 3px; margin-right: 8px; }

        .pb-ringkas { display: flex; align-items: center; gap: 14px; padding: 12px 0; }
        .pb-ringkas + .pb-ringkas { border-top: 1px solid #EEF2F7; }
        .pb-ringkas-ikon { display: flex; height: 46px; width: 46px; flex-shrink: 0; align-items: center; justify-content: center; border-radius: 14px; }

        .pb-tabel { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        .pb-tabel th { padding: 10px 10px; white-space: nowrap; text-align: left; font-size: 11.5px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #8391A7; border-bottom: 1px solid #E8EDF4; }
        .pb-tabel td { padding: 13px 10px; border-bottom: 1px solid #EEF2F7; color: #334155; white-space: nowrap; }
        .pb-tabel tr:last-child td { border-bottom: 0; }
        .pb-tabel .pb-angka { text-align: right; font-variant-numeric: tabular-nums; }
        .pb-tabel .pm-pil { font-size: 11.5px; padding: 4px 9px; }

        .pb-garis-waktu { position: relative; display: grid; gap: 22px; }
        .pb-langkah { position: relative; display: flex; gap: 14px; }
        .pb-langkah:not(:last-child)::after { content: ''; position: absolute; left: 15px; top: 34px; bottom: -20px; width: 2px; background: #D6E9F5; }
        .pb-bulatan { display: flex; height: 32px; width: 32px; flex-shrink: 0; align-items: center; justify-content: center; border-radius: 9999px; }
        .pb-selesai { background: #13A8E0; color: #fff; box-shadow: 0 6px 14px -6px rgba(19, 168, 224, .8); }
        .pb-berjalan { border: 2px solid #13A8E0; background: #fff; color: #13A8E0; }
        .pb-ditolak { background: #DC2626; color: #fff; }
        .pb-belum { border: 2px solid #D5DCE6; background: #F5F8FC; }
        .pb-langkah-judul { font-size: 15px; font-weight: 700; color: #14215A; }
        .pb-langkah.pb-redupkan .pb-langkah-judul { color: #94A3B8; }

        @media (max-width: 1279px) {
            .pb-grid3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .pb-grid2 { grid-template-columns: minmax(0, 1fr); }
        }
        @media (max-width: 767px) {
            .pb-grid3 { grid-template-columns: minmax(0, 1fr); }
            .pb-banner { padding: 22px 18px; }
            .pb-nama { font-size: 30px; }
            .pb-va { width: 100%; }
            .pb-va-nomor { font-size: 17px; letter-spacing: .02em; }
            .pb-titik-hias { display: none; }
        }
    </style>

    {{-- ================= BANNER ================= --}}
    <section class="pb-banner">
        {{-- Hiasan lingkaran transparan (dipotong di dalam banner, menu lonceng tetap bisa keluar banner) --}}
        <div class="pb-hias">
        <span class="pb-bulat" style="right: -60px; top: -90px; height: 300px; width: 300px; background: rgba(255,255,255,.07)"></span>
        <span class="pb-bulat" style="right: 230px; bottom: -150px; height: 260px; width: 260px; background: rgba(255,255,255,.06)"></span>
        <span class="pb-bulat pb-titik-hias" style="right: 46%; top: 50px; height: 34px; width: 34px; background: rgba(255,255,255,.14)"></span>
        <span class="pb-bulat pb-titik-hias" style="right: 49%; top: 120px; height: 14px; width: 14px; background: rgba(255,255,255,.18)"></span>
        </div>

        <div class="pb-isi">
            <div class="min-w-0">
                <span class="pb-tanggal">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" /></svg>
                    {{ F::tanggal(now(), 'l, d F Y') }}
                </span>
                <p class="pb-sapa">Selamat datang kembali,</p>
                <h1 class="pb-nama">{{ $kontrak->nama_mitra ?: '-' }}</h1>
                <div class="mt-3 flex flex-wrap gap-2">
                    <span class="pb-label">
                        <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0a3.001 3.001 0 0 0 3.75-.615A2.993 2.993 0 0 0 9.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 0 0 2.25 1.016c.896 0 1.7-.393 2.25-1.015a3.001 3.001 0 0 0 3.75.614m-16.5 0a3.004 3.004 0 0 1-.621-4.72l1.189-1.19A1.5 1.5 0 0 1 5.378 3h13.243a1.5 1.5 0 0 1 1.06.44l1.19 1.189a3 3 0 0 1-.621 4.72M6.75 18h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75Z" /></svg>
                        {{ $kontrak->sektor ?: '-' }}
                    </span>
                    <span class="pb-label">
                        <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                        {{ $kontrak->kabupaten ?: '-' }}
                    </span>
                </div>
            </div>

            {{-- Kotak kaca Nomor Virtual Account (rata kanan bawah) --}}
            <div class="pb-va">
                <span class="pb-va-ikon">
                    <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0 0 12 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75Z" /></svg>
                </span>
                <div class="min-w-0">
                    <p style="font-size: 12.5px; color: #D6EAFB">Nomor Virtual Account</p>
                    <p class="pb-va-nomor">{{ $vaTampil }}</p>
                </div>
                @if ($kontrak->no_briva)
                    <button type="button" class="pb-salin" x-on:click="salin({{ \Illuminate\Support\Js::from(preg_replace('/\D/', '', (string) $kontrak->no_briva)) }})">
                        <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25" /></svg>
                        Salin
                    </button>
                @endif
            </div>
        </div>

        {{-- Lonceng pemberitahuan (kanan atas) --}}
        <div class="absolute" style="top: 26px; right: 28px" x-data="{ buka: false }" x-on:click.outside="buka = false">
            <button type="button" class="pb-lonceng" style="position: relative" x-on:click="buka = !buka" aria-label="Pemberitahuan">
                <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" /></svg>
                @if ($adaPenting)<span class="pb-lonceng-titik"></span>@endif
            </button>
            <div class="pb-notif" x-show="buka" x-cloak x-transition.opacity>
                <p style="padding: 8px 12px 6px; font-size: 13px; font-weight: 700">Pemberitahuan</p>
                @if ($p['tunggakan'] > 0)
                    <a href="{{ route('portal.konfirmasi') }}">
                        <p style="font-size: 13.5px; font-weight: 700; color: #B91C1C">Ada angsuran terlambat</p>
                        <p class="pb-redup">Tunggakan {{ F::rupiah($p['tunggakan']) }} · {{ $p['bulan_tunggak'] }} angsuran</p>
                    </a>
                @endif
                @forelse ($pemberitahuan as $n)
                    <a href="{{ $n['tautan'] }}">
                        <p style="font-size: 13.5px; font-weight: 700; {{ $n['penting'] ? 'color:#B91C1C' : '' }}">{{ $n['judul'] }}</p>
                        <p class="pb-redup">{{ $n['isi'] }} · {{ $n['waktu']?->diffForHumans() }}</p>
                    </a>
                @empty
                    @if ($p['tunggakan'] <= 0)<p class="pb-redup" style="padding: 6px 12px 12px">Belum ada pemberitahuan.</p>@endif
                @endforelse
            </div>
        </div>
    </section>

    {{-- ================= 3 KARTU ================= --}}
    <div class="pb-grid3">
        {{-- 1. Angsuran Berikutnya --}}
        <section class="pb-kartu">
            <div class="pb-kartu-kepala">
                <h2 class="pb-kartu-judul">Angsuran Berikutnya</h2>
                <span class="pm-pil pm-pil-kuning">{{ $berikut ? 'Ke-'.$berikut['ke'] : '-' }}</span>
            </div>
            @if ($berikut)
                <div class="mt-4 flex items-center gap-4">
                    <div @class(['pb-hari', 'pb-telat' => $sisaHari < 0])>
                        <span class="pb-hari-angka">{{ abs($sisaHari) }}</span>
                        <span class="pb-hari-teks">{{ $sisaHari < 0 ? 'hari terlambat' : ($sisaHari === 0 ? 'hari ini' : 'hari lagi') }}</span>
                    </div>
                    <div class="min-w-0">
                        <p class="pb-redup">Jatuh tempo</p>
                        <p style="font-size: 16px; font-weight: 700">{{ F::tanggal($berikut['jatuh_tempo'], 'd F Y') }}</p>
                        <p class="pb-redup mt-2">Jumlah tagihan</p>
                        <p class="pb-uang" style="font-size: 23px">{{ F::rupiah($berikut['sisa']) }}</p>
                    </div>
                </div>
            @else
                <p class="mt-4 rounded-2xl bg-slate-50 p-4 text-sm text-slate-600">{{ $p['lunas'] ? 'Pinjaman Anda sudah lunas. Terima kasih.' : ($p['disalurkan'] ? '-' : 'Pinjaman belum disalurkan.') }}</p>
            @endif
            <div class="mt-4 flex gap-3">
                <a href="{{ route('portal.konfirmasi') }}" class="pb-tombol-gradasi">
                    <svg width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" /></svg>
                    Konfirmasi Pembayaran
                </a>
                <a href="{{ route('portal.kartu') }}" class="pb-tombol-garis" title="Lihat Kartu Piutang" aria-label="Lihat Kartu Piutang">
                    <svg width="21" height="21" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" /></svg>
                </a>
            </div>
        </section>

        {{-- 2. Progres Pelunasan --}}
        <section class="pb-kartu">
            <div class="pb-kartu-kepala">
                <h2 class="pb-kartu-judul">Progres Pelunasan</h2>
                <span class="pm-pil pm-pil-biru">{{ $persen }}%</span>
            </div>
            <div class="mt-3 flex items-center gap-5">
                <div class="relative shrink-0" style="height: 132px; width: 132px">
                    <svg width="132" height="132" viewBox="0 0 132 132" aria-hidden="true">
                        <defs>
                            <linearGradient id="pb-cincin" x1="0" y1="1" x2="1" y2="0">
                                <stop offset="0" stop-color="#1B2A6B" />
                                <stop offset="1" stop-color="#13A8E0" />
                            </linearGradient>
                        </defs>
                        <circle cx="66" cy="66" r="52" fill="none" stroke="#EAF0F8" stroke-width="13" />
                        <circle cx="66" cy="66" r="52" fill="none" stroke="url(#pb-cincin)" stroke-width="13" stroke-linecap="round"
                                stroke-dasharray="{{ round($isiCincin, 2) }} {{ round($keliling, 2) }}" transform="rotate(-90 66 66)" />
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span style="font-size: 30px; font-weight: 800; line-height: 1">{{ $kartu['lunas_ke'] }}</span>
                        <span class="pb-redup">dari {{ $tenor ?: '-' }}</span>
                    </div>
                </div>
                <div class="pb-legenda min-w-0">
                    <div>
                        <p class="pb-redup"><span class="pb-legenda-titik" style="background:#1B2A6B"></span>Pokok terbayar</p>
                        <p class="pb-uang" style="font-size: 15.5px">{{ F::rupiah($p['angsuran_pokok']) }}</p>
                    </div>
                    <div>
                        <p class="pb-redup"><span class="pb-legenda-titik" style="background:#E2E8F0; border:1px solid #CBD5E1"></span>Sisa pokok</p>
                        <p class="pb-uang" style="font-size: 15.5px">{{ F::rupiah($p['saldo_pokok']) }}</p>
                    </div>
                    <div>
                        <p class="pb-redup"><span class="pb-legenda-titik" style="background:#13A8E0"></span>Lunas</p>
                        <p class="pb-uang" style="font-size: 15.5px">{{ $kartu['jatuh_tempo_akhir'] ? F::tanggal($kartu['jatuh_tempo_akhir'], 'F Y') : '-' }}</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- 3. Ringkasan bertumpuk --}}
        <section class="pb-kartu" style="padding-top: 10px; padding-bottom: 10px">
            <div class="pb-ringkas">
                <span class="pb-ringkas-ikon" style="background:#EEF2FB; color:#1F4AA0">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 0 0-2.25-2.25H15a3 3 0 1 1-6 0H5.25A2.25 2.25 0 0 0 3 12m18 0v6a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 9m18 0V6a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 6v3" /></svg>
                </span>
                <div class="min-w-0">
                    <p class="pb-redup" style="color:#475569">Sisa Pinjaman</p>
                    <p class="pb-uang" style="font-size: 20px">{{ F::rupiah($p['saldo_jumlah']) }}</p>
                    <p class="pb-redup">pokok + jasa tersisa</p>
                </div>
            </div>
            <div class="pb-ringkas">
                <span class="pb-ringkas-ikon" style="background:#E3F5FD; color:#0E8CC0">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" /></svg>
                </span>
                <div class="min-w-0">
                    <p class="pb-redup" style="color:#475569">Cicilan per Bulan</p>
                    <p class="pb-uang" style="font-size: 20px">{{ F::rupiah($kontrak->angsuran_bulanan) }}</p>
                    <p class="pb-redup">@if ($a1)pokok {{ F::angka($a1['pokok']) }} + jasa {{ F::angka($a1['jasa']) }}@else - @endif</p>
                </div>
            </div>
            <div class="pb-ringkas">
                <span class="pb-ringkas-ikon" style="background:#E4F7EC; color:#15803D">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0 0 12 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75Z" /></svg>
                </span>
                <div class="min-w-0">
                    <p class="pb-redup" style="color:#475569">Total Pinjaman</p>
                    <p class="pb-uang" style="font-size: 20px">{{ F::rupiah($p['pinjaman_pokok']) }}</p>
                    <p class="pb-redup">{{ $tenor ? $tenor.' bulan' : '-' }}@if ($mulai && $kartu['jatuh_tempo_akhir']) · {{ F::tanggal($mulai, 'M Y') }} – {{ F::tanggal($kartu['jatuh_tempo_akhir'], 'M Y') }}@endif</p>
                </div>
            </div>
        </section>
    </div>

    {{-- ================= BARIS BAWAH ================= --}}
    <div class="pb-grid2">
        {{-- Jadwal Pembayaran --}}
        <section class="pb-kartu">
            <div class="pb-kartu-kepala">
                <h2 class="pb-kartu-judul">Jadwal Pembayaran</h2>
                <a href="{{ route('portal.kartu') }}" style="font-size: 14px; font-weight: 700; color: #0E8CC0" class="inline-flex items-center gap-1 hover:underline">
                    Lihat semua
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                </a>
            </div>
            <div class="mt-3 overflow-x-auto">
                <table class="pb-tabel">
                    <thead><tr><th>Angsuran</th><th>Jatuh Tempo</th><th class="pb-angka">Pokok</th><th class="pb-angka">Jasa</th><th class="pb-angka">Jumlah</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($potongan as $a)
                            @php [$teksStatus, $kelasStatus] = $statusJadwal($a); @endphp
                            <tr>
                                <td style="font-weight: 700; color: #14215A">{{ $a['ke'] }}</td>
                                <td>{{ F::tanggal($a['jatuh_tempo'], 'd/m/Y') }}</td>
                                <td class="pb-angka">{{ F::angka($a['pokok']) }}</td>
                                <td class="pb-angka">{{ F::angka($a['jasa']) }}</td>
                                <td class="pb-angka" style="font-weight: 800; color: #14215A">{{ F::angka($a['pokok'] + $a['jasa']) }}</td>
                                <td><span class="pm-pil {{ $kelasStatus }}">{{ $teksStatus }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" style="text-align:center; color:#8391A7">-</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Status Konfirmasi Terakhir --}}
        <section class="pb-kartu">
            <h2 class="pb-kartu-judul">Status Konfirmasi Terakhir</h2>
            @if ($konfirmasiTerakhir)
                @php
                    $st = $konfirmasiTerakhir->status;
                    $centang = '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>';
                @endphp
                <ol class="pb-garis-waktu mt-5">
                    {{-- 1. Konfirmasi dikirim: selalu selesai --}}
                    <li class="pb-langkah">
                        <span class="pb-bulatan pb-selesai">{!! $centang !!}</span>
                        <div class="min-w-0">
                            <p class="pb-langkah-judul">Konfirmasi dikirim</p>
                            <p class="pb-redup">{{ F::tanggal($konfirmasiTerakhir->created_at, 'd/m/Y') }} · {{ F::rupiah($konfirmasiTerakhir->jumlah) }} · bukti transfer diunggah</p>
                        </div>
                    </li>
                    {{-- 2. Diperiksa Staf Operasional: berjalan bila masih menunggu --}}
                    <li class="pb-langkah">
                        @if ($st === 'Menunggu')
                            <span class="pb-bulatan pb-berjalan"><svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg></span>
                        @else
                            <span class="pb-bulatan pb-selesai">{!! $centang !!}</span>
                        @endif
                        <div class="min-w-0">
                            <p class="pb-langkah-judul">Diperiksa Staf Operasional @if ($st === 'Menunggu')<span class="pm-pil pm-pil-biru" style="margin-left: 6px; vertical-align: 2px">Sedang diproses</span>@endif</p>
                            <p class="pb-redup">Dicocokkan dengan mutasi Virtual Account</p>
                        </div>
                    </li>
                    {{-- 3. Hasil: Terverifikasi / Ditolak --}}
                    <li @class(['pb-langkah', 'pb-redupkan' => $st === 'Menunggu'])>
                        @if ($st === 'Diterima')
                            <span class="pb-bulatan pb-selesai">{!! $centang !!}</span>
                        @elseif ($st === 'Ditolak')
                            <span class="pb-bulatan pb-ditolak"><svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg></span>
                        @else
                            <span class="pb-bulatan pb-belum"></span>
                        @endif
                        <div class="min-w-0">
                            <p class="pb-langkah-judul" @if ($st === 'Ditolak') style="color:#B91C1C" @endif>{{ $st === 'Ditolak' ? 'Ditolak' : 'Terverifikasi' }}</p>
                            <p class="pb-redup">
                                @if ($st === 'Ditolak')
                                    Alasan: {{ $konfirmasiTerakhir->alasan_tolak ?: '-' }}
                                @elseif ($st === 'Diterima')
                                    {{ F::tanggal($konfirmasiTerakhir->updated_at, 'd/m/Y') }} · pembayaran tercatat di kartu piutang
                                @else
                                    Pembayaran tercatat di kartu piutang
                                @endif
                            </p>
                        </div>
                    </li>
                </ol>
                <p class="pb-redup mt-5">Angsuran ke-{{ $konfirmasiTerakhir->angsuran_ke ?? '-' }} · tanggal transfer {{ F::tanggal($konfirmasiTerakhir->tanggal_bayar, 'd/m/Y') }}</p>
            @else
                <p class="mt-4 rounded-2xl bg-slate-50 p-4 text-sm text-slate-600">Belum ada konfirmasi pembayaran. Setelah transfer ke Virtual Account, kirim konfirmasi lewat menu Konfirmasi Pembayaran.</p>
            @endif
        </section>
    </div>
</x-layouts.mitra>

@elseif ($halaman === 'konfirmasi')
@php
    $belumLunas = collect($kartu['jadwal'])->filter(fn ($a) => $a['status'] !== 'Lunas');
    $pilihAwal = old('angsuran_ke', $berikut['ke'] ?? null);
    $menungguKe = $ringkasan['menunggu_ke'];
    $pilStatus = ['Menunggu' => ['Menunggu verifikasi', 'pm-pil-biru'], 'Diterima' => ['Terverifikasi', 'pm-pil-hijau'], 'Ditolak' => ['Ditolak', 'pm-pil-merah']];
    $kelasIsian = fn (string $nama) => 'pk-isian'.($errors->has($nama) ? ' pk-isian-galat' : '');
@endphp
<x-layouts.mitra :kolektibilitas="$p['kolektibilitas']" judul="Konfirmasi Pembayaran" subjudul="Kirim bukti transfer setelah Anda membayar angsuran ke Virtual Account.">
    <style>
        .pk-grid { display: grid; gap: 18px; grid-template-columns: minmax(0, 1fr) 360px; align-items: start; }
        .pk-kartu { border-radius: 22px; background: #fff; padding: 22px 24px; box-shadow: 0 10px 30px -18px rgba(27, 42, 107, .28); }
        .pk-judul { font-size: 17px; font-weight: 700; color: #14215A; }
        .pk-sub { margin-top: 2px; font-size: 13px; color: #8391A7; }
        .pk-form { margin-top: 18px; display: grid; gap: 16px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .pk-penuh { grid-column: 1 / -1; }
        .pk-label { margin-bottom: 7px; display: block; font-size: 13.5px; font-weight: 700; color: #14215A; }
        .pk-label span { color: #DC2626; }
        .pk-isian {
            display: block; height: 50px; width: 100%; border-radius: 14px; border: 1.5px solid #CBD5E1; background: #fff !important;
            padding: 0 14px; font-size: 14.5px; font-weight: 500; color: #14215A; outline: none; transition: border-color .15s, box-shadow .15s;
        }
        textarea.pk-isian { height: auto; padding: 12px 14px; }
        .pk-isian:hover { border-color: #94A3B8; }
        .pk-isian:focus { border: 2px solid #1B2A6B; box-shadow: 0 0 0 4px rgba(27, 42, 107, .08); }
        .pk-isian[readonly] { background: #F5F8FC !important; color: #475569; border-color: #E2E8F0; }
        .pk-isian-galat, .pk-isian[aria-invalid='true'] { border: 2px solid #DC2626; }
        .pk-uang { position: relative; }
        .pk-uang > span { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); font-size: 14.5px; font-weight: 700; color: #64748B; }
        .pk-uang input { padding-left: 42px; font-size: 17px; font-weight: 800; font-variant-numeric: tabular-nums; }
        .pk-bantu { margin-top: 6px; font-size: 12.5px; color: #64748B; }
        .pk-unggah {
            display: flex; cursor: pointer; flex-wrap: wrap; align-items: center; gap: 14px; border-radius: 18px; border: 2px dashed #BFD0E6;
            background: #F7FAFE; padding: 18px; transition: border-color .15s, background .15s;
        }
        .pk-unggah:hover { border-color: #13A8E0; background: #F0F8FE; }
        .pk-unggah.pk-ada { border-style: solid; border-color: #13A8E0; background: #EFF9FE; }
        .pk-unggah-ikon { display: flex; height: 48px; width: 48px; flex-shrink: 0; align-items: center; justify-content: center; border-radius: 14px; background: linear-gradient(135deg, #1B2A6B, #13A8E0); color: #fff; }
        .pk-pilih { border-radius: 10px; background: #fff; padding: 8px 14px; font-size: 13px; font-weight: 700; color: #1B2A6B; box-shadow: inset 0 0 0 1.5px #CBD5E1; }
        .pk-tombol {
            display: inline-flex; min-height: 52px; align-items: center; justify-content: center; gap: 9px; border-radius: 14px; padding: 0 26px;
            background: linear-gradient(90deg, #1B2A6B, #1F4AA0 60%, #1A8BCF); font-size: 15px; font-weight: 700; color: #fff;
            box-shadow: 0 12px 22px -14px rgba(27, 42, 107, .8);
        }
        .pk-tombol:hover { filter: brightness(1.07); }
        .pk-tombol:disabled { opacity: .65; cursor: wait; }
        .pk-tombol-dua { display: inline-flex; min-height: 52px; align-items: center; border-radius: 14px; padding: 0 22px; font-size: 15px; font-weight: 700; color: #1B2A6B; box-shadow: inset 0 0 0 1.5px #CBD5E1; }
        .pk-tombol-dua:hover { background: #F5F8FC; }

        .pk-va { position: relative; overflow: hidden; border-radius: 22px; background: linear-gradient(120deg, #1B2A6B 0%, #1F4AA0 60%, #13A8E0 130%); padding: 22px; color: #fff; box-shadow: 0 16px 30px -18px rgba(27, 42, 107, .8); }
        .pk-va-nomor { margin-top: 6px; font-size: 26px; font-weight: 800; letter-spacing: .05em; font-variant-numeric: tabular-nums; }
        .pk-va-salin { margin-top: 14px; display: inline-flex; align-items: center; gap: 7px; border-radius: 11px; background: #fff; padding: 9px 14px; font-size: 13.5px; font-weight: 700; color: #1B2A6B; }
        .pk-tagihan { margin-top: 14px; display: flex; align-items: center; justify-content: space-between; gap: 10px; border-radius: 16px; padding: 14px 16px; }
        .pk-langkah { margin-top: 14px; display: grid; gap: 14px; }
        .pk-langkah li { display: flex; gap: 12px; font-size: 13.5px; color: #475569; }
        .pk-no { display: flex; height: 28px; width: 28px; flex-shrink: 0; align-items: center; justify-content: center; border-radius: 9999px; background: #E3F5FD; font-size: 13px; font-weight: 800; color: #0E8CC0; }

        .pk-tabel { width: 100%; border-collapse: collapse; font-size: 14px; }
        .pk-tabel th { padding: 10px 12px; text-align: left; white-space: nowrap; font-size: 11.5px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #8391A7; border-bottom: 1px solid #E8EDF4; }
        .pk-tabel td { padding: 13px 12px; border-bottom: 1px solid #EEF2F7; color: #334155; vertical-align: middle; }
        .pk-tabel tr:last-child td { border-bottom: 0; }
        .pk-angka { text-align: right !important; font-variant-numeric: tabular-nums; white-space: nowrap; }

        @media (max-width: 1279px) { .pk-grid { grid-template-columns: minmax(0, 1fr); } }
        @media (max-width: 639px) { .pk-form { grid-template-columns: minmax(0, 1fr); } .pk-kartu { padding: 18px 16px; } }
    </style>

    <div class="pk-grid">
        {{-- ================= FORM ================= --}}
        <section class="pk-kartu">
            <h2 class="pk-judul">Form Konfirmasi</h2>
            <p class="pk-sub">Isi sesuai bukti transfer. Konfirmasi akan diperiksa Staf Operasional.</p>

            @if (! $p['disalurkan'] || $p['lunas'])
                <p class="mt-4 rounded-2xl bg-slate-50 p-4 text-sm text-slate-600">{{ $p['lunas'] ? 'Pinjaman Anda sudah lunas. Terima kasih.' : 'Pinjaman belum disalurkan, konfirmasi belum dapat dikirim.' }}</p>
            @else
                <form method="POST" action="{{ route('portal.konfirmasi.kirim') }}" enctype="multipart/form-data" class="pk-form"
                      data-judul="Kirim konfirmasi pembayaran?" data-konfirmasi="Pastikan tanggal, jumlah, dan bukti transfer sudah sesuai. Konfirmasi akan diperiksa Staf Operasional."
                      x-data="{ kirim: false, jadwal: {{ Js::from($belumLunas->mapWithKeys(fn ($a) => [$a['ke'] => F::angka($a['pokok'] + $a['jasa'] - $a['terbayar'])])) }}, ke: '{{ $pilihAwal }}', jumlah: {{ Js::from(old('jumlah', $berikut ? F::angka($berikut['sisa']) : '')) }}, namaFile: '' }"
                      x-on:submit="kirim = true">
                    @csrf
                    <input type="hidden" name="token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                    <div>
                        <label class="pk-label" for="pk-kontrak">Nomor Kontrak</label>
                        <input id="pk-kontrak" value="{{ $kontrak->no_kontrak }}" readonly class="pk-isian">
                    </div>
                    <div>
                        <label class="pk-label" for="f-ke">Angsuran ke <span>*</span></label>
                        <select id="f-ke" name="angsuran_ke" x-model="ke" x-on:change="jumlah = jadwal[ke] ?? jumlah" required class="{{ $kelasIsian('angsuran_ke') }}" @if ($errors->has('angsuran_ke')) aria-invalid="true" @endif>
                            @foreach ($belumLunas as $a)
                                <option value="{{ $a['ke'] }}" @selected((string) $pilihAwal === (string) $a['ke'])>Ke-{{ $a['ke'] }} · jatuh tempo {{ F::tanggal($a['jatuh_tempo'], 'd/m/Y') }}{{ in_array($a['status'], ['Tertunggak', 'Sebagian'], true) ? ' (terlambat)' : '' }}{{ in_array((int) $a['ke'], $menungguKe, true) ? ' · sedang diverifikasi' : '' }}</option>
                            @endforeach
                        </select>
                        @error('angsuran_ke')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="pk-label" for="f-tanggal_bayar">Tanggal Transfer <span>*</span></label>
                        <input id="f-tanggal_bayar" type="date" name="tanggal_bayar" value="{{ old('tanggal_bayar', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required class="{{ $kelasIsian('tanggal_bayar') }}" @if ($errors->has('tanggal_bayar')) aria-invalid="true" @endif>
                        @error('tanggal_bayar')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="pk-label" for="f-jumlah">Jumlah Dibayar <span>*</span></label>
                        <div class="pk-uang relative">
                            <span>Rp</span>
                            <input id="f-jumlah" name="jumlah" x-model="jumlah" inputmode="numeric" autocomplete="off" data-uang required class="{{ $kelasIsian('jumlah') }}" @if ($errors->has('jumlah')) aria-invalid="true" @endif>
                        </div>
                        @error('jumlah')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                        <p class="pk-bantu hint-isian" x-text="'Tagihan angsuran ke-' + ke + ': Rp' + (jadwal[ke] ?? '-')"></p>
                    </div>
                    <div class="pk-penuh">
                        <label class="pk-label" for="pk-va">Ditransfer ke</label>
                        <input id="pk-va" value="Virtual Account {{ $vaTampil }}" readonly class="pk-isian">
                    </div>
                    <div class="pk-penuh">
                        <label class="pk-label" for="f-nama_pengirim">Nama pemilik rekening <span style="color:#94A3B8; font-weight:500">(isi bila berbeda dengan nama Anda)</span></label>
                        <input id="f-nama_pengirim" name="nama_pengirim" value="{{ old('nama_pengirim') }}" maxlength="100" class="{{ $kelasIsian('nama_pengirim') }}" @if ($errors->has('nama_pengirim')) aria-invalid="true" @endif>
                        @error('nama_pengirim')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                    </div>
                    <div class="pk-penuh">
                        <span class="pk-label">Bukti Transfer <span>*</span></span>
                        {{-- label tersembunyi: dipakai pesan validasi "Bukti transfer wajib diunggah." --}}
                        <label for="pk-bukti" class="sr-only">Bukti transfer</label>
                        <label class="pk-unggah" :class="namaFile && 'pk-ada'">
                            <span class="pk-unggah-ikon">
                                <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" /></svg>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-bold text-navy-800" x-text="namaFile || 'Unggah foto atau PDF bukti transfer'"></span>
                                <span class="text-xs text-slate-500">JPG, PNG, atau PDF · maksimal 2 MB</span>
                            </span>
                            <input id="pk-bukti" type="file" name="bukti" accept=".jpg,.jpeg,.png,.pdf" required class="sr-only" x-on:change="namaFile = $event.target.files[0]?.name ?? ''">
                            <span class="pk-pilih" x-text="namaFile ? 'Ganti file' : 'Pilih file'">Pilih file</span>
                        </label>
                        @error('bukti')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                    </div>
                    <div class="pk-penuh">
                        <label class="pk-label" for="f-catatan">Catatan <span style="color:#94A3B8; font-weight:500">(opsional)</span></label>
                        <textarea id="f-catatan" name="catatan" rows="3" maxlength="255" class="{{ $kelasIsian('catatan') }}" placeholder="Misalnya: transfer dari rekening keluarga">{{ old('catatan') }}</textarea>
                        @error('catatan')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                    </div>
                    <div class="pk-penuh flex flex-wrap gap-3" style="padding-top: 4px">
                        <button type="submit" class="pk-tombol" x-bind:disabled="kirim">
                            <svg width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" /></svg>
                            Kirim Konfirmasi
                        </button>
                        <a href="{{ route('portal.index') }}" class="pk-tombol-dua">Batal</a>
                    </div>
                </form>
            @endif
        </section>

        {{-- ================= SAMPING ================= --}}
        <div class="grid" style="gap: 18px">
            <section class="pk-va">
                <span class="pointer-events-none absolute" style="right:-50px; top:-60px; height:180px; width:180px; border-radius:9999px; background:rgba(255,255,255,.08)"></span>
                <p style="font-size: 13px; color: #CFE3FB">Nomor Virtual Account</p>
                <p class="pk-va-nomor">{{ $vaTampil }}</p>
                <p style="margin-top: 4px; font-size: 12.5px; color: #CFE3FB">Gunakan nomor ini setiap membayar angsuran kontrak {{ $kontrak->no_kontrak }}.</p>
                @if ($kontrak->no_briva)
                    <button type="button" class="pk-va-salin" x-on:click="salin({{ \Illuminate\Support\Js::from(preg_replace('/\D/', '', (string) $kontrak->no_briva)) }})">
                        <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25" /></svg>
                        Salin nomor VA
                    </button>
                @endif
            </section>

            <section class="pk-kartu">
                <h3 class="pk-judul" style="font-size: 16px">Tagihan Anda</h3>
                @if ($p['tunggakan'] > 0)
                    <div class="pk-tagihan" style="background: #FEF2F2">
                        <div><p style="font-size: 12.5px; font-weight: 700; color: #B91C1C">Tunggakan</p><p class="pb-0" style="font-size: 12px; color: #B91C1C">{{ $p['bulan_tunggak'] }} angsuran terlambat</p></div>
                        <p style="font-size: 18px; font-weight: 800; color: #B91C1C; font-variant-numeric: tabular-nums">{{ F::rupiah($p['tunggakan']) }}</p>
                    </div>
                @endif
                <div class="pk-tagihan" style="background: #F5F8FC">
                    <div>
                        <p style="font-size: 12.5px; color: #64748B">Angsuran berikutnya</p>
                        <p style="font-size: 14px; font-weight: 700; color: #14215A">{{ $berikut ? 'Ke-'.$berikut['ke'].' · '.F::tanggal($berikut['jatuh_tempo'], 'd M Y') : '-' }}</p>
                    </div>
                    <p style="font-size: 18px; font-weight: 800; color: #14215A; font-variant-numeric: tabular-nums">{{ $berikut ? F::rupiah($berikut['sisa']) : '-' }}</p>
                </div>
            </section>

            <section class="pk-kartu">
                <h3 class="pk-judul" style="font-size: 16px">Langkah konfirmasi</h3>
                <ol class="pk-langkah">
                    <li><span class="pk-no">1</span><span>Transfer angsuran ke Virtual Account di atas.</span></li>
                    <li><span class="pk-no">2</span><span>Pilih angsuran, isi tanggal dan jumlah transfer.</span></li>
                    <li><span class="pk-no">3</span><span>Unggah bukti transfer, lalu kirim.</span></li>
                    <li><span class="pk-no">4</span><span>Staf Operasional mencocokkan dengan mutasi VA. Status tampil di Riwayat Konfirmasi.</span></li>
                </ol>
            </section>
        </div>
    </div>

    {{-- ================= RIWAYAT ================= --}}
    <section class="pk-kartu" style="margin-top: 18px">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="pk-judul">Riwayat Konfirmasi</h2>
                <p class="pk-sub">Status diperbarui setelah diverifikasi Staf Operasional.</p>
            </div>
        </div>
        <div class="mt-3 overflow-x-auto">
            <table class="pk-tabel">
                <thead><tr><th>Dikirim</th><th>Angsuran</th><th>Tanggal transfer</th><th class="pk-angka">Jumlah</th><th>Bukti</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($konfirmasi as $k)
                        @php [$teks, $kelas] = $pilStatus[$k->status] ?? [$k->status, 'pm-pil-abu']; @endphp
                        <tr>
                            <td style="white-space: nowrap">{{ F::tanggal($k->created_at, 'd/m/Y H:i') }}</td>
                            <td style="font-weight: 700; color: #14215A">{{ $k->angsuran_ke ? 'Ke-'.$k->angsuran_ke : '-' }}</td>
                            <td style="white-space: nowrap">{{ F::tanggal($k->tanggal_bayar, 'd/m/Y') }}</td>
                            <td class="pk-angka" style="font-weight: 800; color: #14215A">{{ F::rupiah($k->jumlah) }}</td>
                            <td>
                                <a href="{{ route('portal.bukti', $k) }}" target="_blank" class="inline-flex items-center gap-1 text-sm font-bold hover:underline" style="color: #0E8CC0">
                                    <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                                    Lihat
                                </a>
                            </td>
                            <td>
                                <span class="pm-pil {{ $kelas }}">{{ $teks }}</span>
                                @if ($k->status === 'Ditolak' && $k->alasan_tolak)<p style="margin-top: 4px; font-size: 12px; color: #B91C1C">Alasan: {{ $k->alasan_tolak }}</p>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="padding: 26px; text-align: center; color: #8391A7">Belum ada konfirmasi pembayaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.mitra>

@elseif ($halaman === 'kartu')
<x-layouts.mitra :kolektibilitas="$p['kolektibilitas']" judul="Kartu Piutang" subjudul="Rincian pinjaman, pembayaran, dan jadwal angsuran Anda.">
    <div class="mb-4 flex justify-end print:hidden"><button type="button" onclick="window.print()" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-navy-800 px-5 text-sm font-semibold text-white"><x-ikon nama="cetak" class="h-4 w-4" /> Cetak kartu piutang</button></div>
    <x-kartu-isi :kartu="$kartu" :tanggal="now()->toDateString()" />
    @php $surat = $kontrak->penagihan->where('cara', 'Surat')->sortByDesc('tanggal'); @endphp
    @if ($surat->isNotEmpty())
        <section class="mt-5 rounded-3xl bg-inti-50 p-6 ring-1 ring-inti-200 print:hidden">
            <h2 class="font-semibold text-inti-700">Surat tagihan dari Unit TJSL</h2>
            <ul class="mt-2 space-y-1 text-sm text-inti-800">@foreach ($surat as $s)<li>{{ $s->nomor_surat }} · {{ F::tanggal($s->tanggal) }} · tunggakan {{ F::rupiah($s->tunggakan) }}</li>@endforeach</ul>
        </section>
    @endif
</x-layouts.mitra>

@else
@php
    $jumlahPesan = $kritik->count();
    $jumlahDitanggapi = $kritik->where('status', 'Ditanggapi')->count();
    $jumlahMenunggu = $jumlahPesan - $jumlahDitanggapi;
    $namaSaya = $kontrak?->nama_mitra ?: auth()->user()->nama;
@endphp
<x-layouts.mitra :kolektibilitas="$p['kolektibilitas']" judul="Kritik & Saran" subjudul="Sampaikan kritik, saran, atau pertanyaan untuk Unit TJSL PT INTI.">
    <style>
        .ks-banner { position: relative; overflow: hidden; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 20px; border-radius: 24px; background: linear-gradient(115deg, #1B2A6B 0%, #1F4AA0 55%, #13A8E0 120%); padding: 24px 28px; color: #fff; box-shadow: 0 18px 34px -20px rgba(27, 42, 107, .85); }
        .ks-hias { position: absolute; inset: 0; overflow: hidden; pointer-events: none; }
        .ks-hias span { position: absolute; border-radius: 9999px; background: rgba(255, 255, 255, .08); }
        .ks-banner-ikon { display: flex; height: 54px; width: 54px; flex-shrink: 0; align-items: center; justify-content: center; border-radius: 16px; background: rgba(255, 255, 255, .16); box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .25); }
        .ks-banner h2 { font-size: 21px; font-weight: 800; letter-spacing: -.01em; }
        .ks-banner p { margin-top: 3px; font-size: 13.5px; color: #D5E5FB; max-width: 520px; }
        .ks-statistik { position: relative; display: flex; gap: 10px; }
        .ks-stat { min-width: 98px; border-radius: 16px; background: rgba(255, 255, 255, .13); padding: 10px 14px; box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .2); }
        .ks-stat b { display: block; font-size: 22px; font-weight: 800; line-height: 1.1; font-variant-numeric: tabular-nums; }
        .ks-stat small { font-size: 12px; color: #D5E5FB; }

        .ks-grid { margin-top: 18px; display: grid; gap: 18px; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); align-items: stretch; }
        .ks-grid > .ks-kartu { display: flex; flex-direction: column; }
        .ks-grid form { display: flex; flex: 1; flex-direction: column; }
        .ks-kartu { border-radius: 22px; background: #fff; padding: 22px 24px; box-shadow: 0 10px 30px -18px rgba(27, 42, 107, .28); }
        .ks-judul { font-size: 17px; font-weight: 700; color: #14215A; }
        .ks-sub { margin-top: 2px; font-size: 13px; color: #8391A7; }
        .ks-label { margin: 18px 0 8px; display: block; font-size: 13.5px; font-weight: 700; color: #14215A; }
        .ks-label span { color: #DC2626; }
        .ks-isian { display: block; width: 100%; flex: 1; min-height: 140px; resize: vertical; border-radius: 16px; border: 1.5px solid #CBD5E1; background: #fff !important; padding: 14px 16px; font-size: 14.5px; line-height: 1.6; color: #14215A; outline: none; transition: border-color .15s, box-shadow .15s; }
        .ks-isian:hover { border-color: #94A3B8; }
        .ks-isian:focus { border: 2px solid #1B2A6B; box-shadow: 0 0 0 4px rgba(27, 42, 107, .08); }
        .ks-isian[aria-invalid='true'] { border: 2px solid #DC2626; }
        .ks-bawah-form { margin-top: 16px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
        .ks-hitung { font-size: 12.5px; color: #8391A7; font-variant-numeric: tabular-nums; }
        .ks-tombol { display: inline-flex; min-height: 50px; align-items: center; justify-content: center; gap: 9px; border-radius: 14px; padding: 0 26px; background: linear-gradient(90deg, #1B2A6B, #1F4AA0 60%, #1A8BCF); font-size: 15px; font-weight: 700; color: #fff; box-shadow: 0 12px 22px -14px rgba(27, 42, 107, .8); }
        .ks-tombol:hover { filter: brightness(1.07); }
        .ks-tombol:disabled { opacity: .65; cursor: wait; }

        .ks-info li { display: flex; gap: 12px; font-size: 13.5px; color: #475569; }
        .ks-info { display: flex; flex-direction: column; gap: 20px; }
        .ks-info-ikon { display: flex; height: 34px; width: 34px; flex-shrink: 0; align-items: center; justify-content: center; border-radius: 11px; background: #E3F5FD; color: #0E8CC0; }
        .ks-info b { display: block; color: #14215A; font-size: 13.5px; }

        .ks-tab { display: inline-flex; gap: 4px; border-radius: 14px; background: #EEF2F8; padding: 4px; }
        .ks-tab button { border-radius: 11px; padding: 7px 14px; font-size: 13px; font-weight: 600; color: #64748B; }
        .ks-tab button.ks-tab-aktif { background: #fff; color: #1B2A6B; box-shadow: 0 2px 8px -4px rgba(20, 33, 90, .35); }
        .ks-utas { margin-top: 16px; display: grid; gap: 14px; }
        .ks-item { border-radius: 18px; background: #F7FAFE; padding: 16px 18px; box-shadow: inset 0 0 0 1px #E8EEF6; }
        .ks-item-atas { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; }
        .ks-pengirim { display: flex; align-items: center; gap: 10px; }
        .ks-av { display: flex; height: 34px; width: 34px; flex-shrink: 0; align-items: center; justify-content: center; border-radius: 9999px; font-size: 12.5px; font-weight: 800; }
        .ks-av-saya { background: linear-gradient(135deg, #1B2A6B, #13A8E0); color: #fff; }
        .ks-av-tjsl { background: #fff; box-shadow: inset 0 0 0 1px #E2E8F0; }
        .ks-av-tjsl img { height: 12px; width: auto; }
        .ks-nama { font-size: 13.5px; font-weight: 700; color: #14215A; }
        .ks-waktu { font-size: 12px; color: #8391A7; }
        .ks-gelembung { margin: 10px 0 0 44px; width: fit-content; max-width: min(720px, calc(100% - 44px)); white-space: pre-line; border-radius: 4px 16px 16px 16px; background: #fff; padding: 12px 14px; font-size: 14px; line-height: 1.6; color: #334155; box-shadow: 0 1px 0 #E8EEF6; }
        .ks-balas { margin: 12px 0 0 44px; max-width: 760px; border-left: 3px solid #13A8E0; padding-left: 14px; }
        .ks-balas .ks-gelembung { margin-left: 0; background: #E9F7FD; color: #14215A; border-radius: 16px 4px 16px 16px; }
        .ks-tunggu { margin: 10px 0 0 44px; display: inline-flex; align-items: center; gap: 8px; font-size: 12.5px; color: #8391A7; }
        .ks-kosong { border-radius: 18px; border: 2px dashed #D6E0EE; padding: 34px 20px; text-align: center; color: #8391A7; }
        .ks-kosong-ikon { margin: 0 auto 10px; display: flex; height: 56px; width: 56px; align-items: center; justify-content: center; border-radius: 18px; background: #EEF4FC; color: #1F4AA0; }

        @media (max-width: 1100px) { .ks-grid { grid-template-columns: minmax(0, 1fr); } }
        @media (max-width: 639px) {
            .ks-banner { padding: 20px; } .ks-statistik { width: 100%; } .ks-stat { flex: 1; min-width: 0; }
            .ks-kartu { padding: 18px 16px; } .ks-gelembung, .ks-balas, .ks-tunggu { margin-left: 0; }
        }
    </style>

    {{-- ================= BANNER ================= --}}
    <section class="ks-banner">
        <div class="ks-hias"><span style="right:-60px; top:-80px; height:220px; width:220px"></span><span style="right:180px; bottom:-90px; height:160px; width:160px"></span></div>
        <div class="relative flex items-center gap-4">
            <span class="ks-banner-ikon">
                <svg width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" /></svg>
            </span>
            <div>
                <h2>Halo, {{ $namaSaya }}</h2>
                <p>Suara Anda membantu Unit TJSL PT INTI memperbaiki layanan. Sampaikan kritik, saran, atau pertanyaan seputar pinjaman Anda.</p>
            </div>
        </div>
        <div class="ks-statistik">
            <div class="ks-stat"><b>{{ $jumlahPesan }}</b><small>Pesan terkirim</small></div>
            <div class="ks-stat"><b>{{ $jumlahDitanggapi }}</b><small>Sudah ditanggapi</small></div>
            <div class="ks-stat"><b>{{ $jumlahMenunggu }}</b><small>Menunggu</small></div>
        </div>
    </section>

    <div class="ks-grid">
        {{-- ================= FORM ================= --}}
        <section class="ks-kartu">
            <h2 class="ks-judul">Tulis Pesan</h2>
            <p class="ks-sub">Pesan Anda dikirim langsung ke Tim TJSL dan tanggapannya akan tampil di halaman ini.</p>

            <form method="POST" action="{{ route('portal.kritik.kirim') }}" x-data="{ kirim: false, isi: {{ Js::from(old('isi', '')) }} }" x-on:submit="kirim = true">
                @csrf
                <label for="f-isi" class="ks-label" style="margin-top: 18px">Isi pesan <span>*</span></label>
                <textarea id="f-isi" name="isi" x-ref="isi" x-model="isi" maxlength="2000" required class="ks-isian"
                          placeholder="Contoh: Saya ingin menanyakan cara mengubah tanggal pembayaran angsuran…"
                          @if ($errors->has('isi')) aria-invalid="true" @endif></textarea>
                @error('isi')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror

                <div class="ks-bawah-form">
                    <span class="ks-hitung"><span x-text="isi.length">0</span> / 2000 karakter</span>
                    <button type="submit" class="ks-tombol" x-bind:disabled="kirim">
                        <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" /></svg>
                        <span x-text="kirim ? 'Mengirim…' : 'Kirim Pesan'">Kirim Pesan</span>
                    </button>
                </div>
            </form>
        </section>

        {{-- ================= INFO ================= --}}
        <section class="ks-kartu">
            <h3 class="ks-judul" style="font-size: 16px">Agar pesan mudah ditindaklanjuti</h3>
            <ul class="ks-info" style="margin: 18px 0 20px">
                <li><span class="ks-info-ikon"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" /></svg></span><span><b>Satu pesan, satu hal</b>Kirim pesan terpisah untuk hal yang berbeda supaya tanggapannya lebih jelas.</span></li>
                <li><span class="ks-info-ikon"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg></span><span><b>Tulis dengan jelas</b>Sebutkan tanggal, angsuran ke berapa, atau jumlah jika berkaitan dengan pembayaran.</span></li>
                <li><span class="ks-info-ikon"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" /></svg></span><span><b>Pantau tanggapan</b>Tanggapan Tim TJSL tampil di Riwayat Pesan dan di lonceng Beranda.</span></li>
            </ul>
            <div style="margin-top: auto; display: flex; flex-wrap: wrap; align-items: center; gap: 8px; border-top: 1px solid #EEF2F7; padding-top: 14px"><span style="font-size: 12.5px; color: #8391A7; margin-right: 2px">Status pesan:</span>
                <span class="pm-pil pm-pil-titik pm-pil-biru">Menunggu tanggapan</span>
                <span class="pm-pil pm-pil-titik pm-pil-hijau">Ditanggapi</span>
            </div>
        </section>
    </div>

    {{-- ================= RIWAYAT ================= --}}
    <section class="ks-kartu" style="margin-top: 18px" x-data="{ tab: 'semua' }">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="ks-judul">Riwayat Pesan</h2>
                <p class="ks-sub">Pesan yang pernah Anda kirim beserta tanggapan Tim TJSL.</p>
            </div>
            @if ($jumlahPesan)
                <div class="ks-tab" role="tablist">
                    <button type="button" :class="tab === 'semua' && 'ks-tab-aktif'" x-on:click="tab = 'semua'">Semua ({{ $jumlahPesan }})</button>
                    <button type="button" :class="tab === 'Baru' && 'ks-tab-aktif'" x-on:click="tab = 'Baru'">Menunggu ({{ $jumlahMenunggu }})</button>
                    <button type="button" :class="tab === 'Ditanggapi' && 'ks-tab-aktif'" x-on:click="tab = 'Ditanggapi'">Ditanggapi ({{ $jumlahDitanggapi }})</button>
                </div>
            @endif
        </div>

        <div class="ks-utas">
            @forelse ($kritik as $k)
                @php $sudah = $k->status === 'Ditanggapi'; @endphp
                <article class="ks-item" x-show="tab === 'semua' || tab === '{{ $sudah ? 'Ditanggapi' : 'Baru' }}'">
                    <div class="ks-item-atas">
                        <div class="ks-pengirim">
                            <span class="ks-av ks-av-saya">{{ mb_strtoupper(mb_substr((string) $namaSaya, 0, 1)) }}</span>
                            <div><p class="ks-nama">Anda</p><p class="ks-waktu">{{ F::tanggal($k->created_at, 'd M Y · H:i') }}</p></div>
                        </div>
                        <span class="pm-pil pm-pil-titik {{ $sudah ? 'pm-pil-hijau' : 'pm-pil-biru' }}">{{ $sudah ? 'Ditanggapi' : 'Menunggu tanggapan' }}</span>
                    </div>
                    <div class="ks-gelembung">{{ $k->isi }}</div>

                    @if ($k->tanggapan)
                        <div class="ks-balas">
                            <div class="ks-pengirim">
                                <span class="ks-av ks-av-tjsl"><img src="{{ asset('img/logo-inti.png') }}" alt=""></span>
                                <div><p class="ks-nama">Tim TJSL PT INTI</p><p class="ks-waktu">{{ $k->updated_at ? F::tanggal($k->updated_at, 'd M Y · H:i') : '' }}</p></div>
                            </div>
                            <div class="ks-gelembung" style="margin-top: 10px">{{ $k->tanggapan }}</div>
                        </div>
                    @else
                        <p class="ks-tunggu">
                            <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                            Pesan sudah diterima, menunggu tanggapan Tim TJSL.
                        </p>
                    @endif
                </article>
            @empty
                <div class="ks-kosong">
                    <span class="ks-kosong-ikon"><svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" /></svg></span>
                    <p style="font-weight: 700; color: #14215A">Belum ada pesan</p>
                    <p style="margin-top: 2px; font-size: 13px">Pesan pertama Anda akan tampil di sini.</p>
                </div>
            @endforelse
        </div>
    </section>
</x-layouts.mitra>
@endif
