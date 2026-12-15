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
<x-layouts.mitra judul="Beranda">
    <section class="relative overflow-hidden rounded-3xl bg-navy-800 px-6 py-7 text-white sm:px-8">
        <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-white/5"></div>
        <div class="relative flex flex-wrap items-center justify-between gap-6">
            <div>
                <p class="text-sm text-navy-200">Selamat datang kembali,</p>
                <h1 class="mt-1 text-3xl font-bold">{{ $kontrak->nama_mitra }}</h1>
                <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold">
                    <span class="rounded-full bg-white/10 px-3 py-1.5">No Kontrak {{ $kontrak->no_kontrak }}</span>
                    <span class="rounded-full bg-white/10 px-3 py-1.5">Sektor {{ $kontrak->sektor }}</span>
                    <span class="rounded-full bg-white/10 px-3 py-1.5">{{ $kontrak->kabupaten }}</span>
                </div>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('portal.konfirmasi') }}" class="inline-flex min-h-12 items-center gap-2 rounded-xl bg-inti-600 px-5 text-sm font-semibold text-white hover:bg-inti-700"><x-ikon nama="unduh" class="h-4 w-4" /> Konfirmasi Pembayaran</a>
                <a href="{{ route('portal.kartu') }}" class="inline-flex min-h-12 items-center rounded-xl bg-kertas px-5 text-sm font-semibold text-navy-800 hover:bg-navy-50">Lihat Kartu Piutang</a>
            </div>
        </div>
    </section>

    <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-3xl bg-kertas p-5 ring-1 ring-slate-200">
            <p class="text-sm text-slate-500">Sisa Pinjaman</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-navy-800">{{ F::rupiah($p['saldo_jumlah']) }}</p>
            <p class="mt-1 text-xs text-slate-500">Pokok {{ F::rupiah($p['saldo_pokok']) }} + jasa {{ F::rupiah($p['saldo_jasa']) }} · dari pinjaman {{ F::rupiah($p['pinjaman_pokok']) }}</p>
        </div>
        <div class="rounded-3xl bg-kertas p-5 ring-1 ring-slate-200">
            <p class="text-sm text-slate-500">Cicilan per Bulan</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-navy-800">{{ F::rupiah($kontrak->angsuran_bulanan) }}</p>
            @php $a1 = $kartu['jadwal'][0] ?? null; @endphp
            <p class="mt-1 text-xs text-slate-500">@if ($a1)Pokok {{ F::rupiah($a1['pokok']) }} + jasa {{ F::rupiah($a1['jasa']) }}@endif</p>
        </div>
        <div @class(['rounded-3xl p-5 ring-1', 'bg-amber-50 ring-amber-200' => $berikut && ! ($p['tunggakan'] > 0), 'bg-inti-50 ring-inti-200' => $p['tunggakan'] > 0, 'bg-emerald-50 ring-emerald-200' => ! $berikut])>
            @if ($p['tunggakan'] > 0)
                <p class="text-sm font-semibold text-inti-700">Tunggakan</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-inti-700">{{ F::rupiah($p['tunggakan']) }}</p>
                <p class="mt-1 text-xs text-inti-700">{{ $p['bulan_tunggak'] }} angsuran terlambat · mohon segera dibayar</p>
            @elseif ($berikut)
                <p class="text-sm font-semibold text-amber-800">Jatuh Tempo Berikutnya</p>
                <p class="mt-1 text-2xl font-bold text-amber-800">{{ F::tanggal($berikut['jatuh_tempo'], 'd F Y') }}</p>
                <p class="mt-1 text-xs text-amber-800">Angsuran ke-{{ $berikut['ke'] }} · {{ F::rupiah($berikut['sisa']) }}</p>
            @else
                <p class="text-sm font-semibold text-emerald-700">Status</p>
                <p class="mt-1 text-2xl font-bold text-emerald-700">{{ $p['lunas'] ? 'Lunas' : 'Belum disalurkan' }}</p>
            @endif
        </div>
        <div class="rounded-3xl bg-kertas p-5 ring-1 ring-slate-200" x-data="{ tersalin: false }">
            <p class="text-sm text-slate-500">Nomor Virtual Account</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-navy-800">{{ $vaTampil }}</p>
            <button type="button" class="mt-2 inline-flex min-h-10 items-center rounded-xl px-3 text-xs font-semibold text-navy-800 ring-1 ring-slate-300 hover:bg-slate-50"
                    x-on:click="navigator.clipboard?.writeText('{{ $va }}'); tersalin = true; setTimeout(() => tersalin = false, 2000)">
                <span x-show="!tersalin">Salin nomor</span><span x-show="tersalin" x-cloak>Tersalin</span>
            </button>
        </div>
    </div>

    <div class="mt-5 grid gap-5 xl:grid-cols-2">
        <section class="rounded-3xl bg-kertas p-6 ring-1 ring-slate-200">
            <h2 class="font-semibold text-navy-800">Progres Pelunasan</h2>
            <div class="mt-3 flex items-center justify-between text-sm text-slate-600">
                <span>Angsuran ke <strong>{{ $kartu['lunas_ke'] }}</strong> dari <strong>{{ $kontrak->lama_bulan }}</strong> · pokok terbayar {{ F::rupiah($p['angsuran_pokok']) }}</span>
                <span class="font-bold text-inti-600">{{ $kartu['persen_lunas'] }}%</span>
            </div>
            <div class="mt-2 h-3 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-inti-600" style="width: {{ $kartu['persen_lunas'] }}%"></div></div>
            <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-2xl bg-slate-50 p-3"><p class="text-xs text-slate-500">Mulai Cicil</p><p class="font-semibold">{{ F::tanggal($kontrak->mulai_cicil, 'd F Y') }}</p></div>
                <div class="rounded-2xl bg-slate-50 p-3"><p class="text-xs text-slate-500">Jatuh Tempo Kontrak</p><p class="font-semibold">{{ F::tanggal($kartu['jatuh_tempo_akhir'], 'd F Y') }}</p></div>
            </div>
        </section>

        <section class="rounded-3xl bg-kertas p-6 ring-1 ring-slate-200">
            <h2 class="font-semibold text-navy-800">Status Konfirmasi Terakhir</h2>
            @if ($konfirmasiTerakhir)
                @php $st = $konfirmasiTerakhir->status; @endphp
                <ol class="mt-4 space-y-4 text-sm">
                    <li class="flex gap-3"><span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-navy-800 text-white"><x-ikon nama="centang" class="h-4 w-4" /></span>
                        <div><p class="font-semibold">Konfirmasi dikirim</p><p class="text-xs text-slate-500">{{ F::tanggal($konfirmasiTerakhir->tanggal_bayar, 'd/m/Y') }} · {{ F::rupiah($konfirmasiTerakhir->jumlah) }} · bukti transfer diunggah</p></div></li>
                    <li class="flex gap-3"><span @class(['mt-0.5 h-6 w-6 shrink-0 rounded-full border-2', 'border-amber-500' => $st === 'Menunggu', 'border-navy-800 bg-navy-800' => $st !== 'Menunggu'])></span>
                        <div><p class="font-semibold">Diperiksa Staf Operasional</p><p class="text-xs text-slate-500">Dicocokkan dengan penerimaan Virtual Account</p></div></li>
                    <li class="flex gap-3"><span @class(['mt-0.5 h-6 w-6 shrink-0 rounded-full border-2', 'border-slate-300' => $st === 'Menunggu', 'border-emerald-600 bg-emerald-600' => $st === 'Diterima', 'border-inti-600 bg-inti-600' => $st === 'Ditolak'])></span>
                        <div><p class="font-semibold">{{ $st === 'Menunggu' ? 'Terverifikasi / Ditolak' : ($st === 'Diterima' ? 'Terverifikasi' : 'Ditolak') }}</p>
                            <p class="text-xs text-slate-500">{{ $st === 'Menunggu' ? 'Hasil verifikasi tampil di sini' : ($st === 'Ditolak' ? $konfirmasiTerakhir->alasan_tolak : 'Pembayaran sudah tercatat di kartu piutang') }}</p></div></li>
                </ol>
            @else
                <p class="mt-4 text-sm text-slate-500">Belum ada konfirmasi pembayaran. Setelah transfer ke Virtual Account, kirim konfirmasi lewat menu Konfirmasi Pembayaran.</p>
            @endif
        </section>
    </div>

    <section class="mt-5 rounded-3xl bg-kertas ring-1 ring-slate-200">
        <div class="flex flex-wrap items-center justify-between gap-2 px-6 pt-5"><h2 class="font-semibold text-navy-800">Jadwal Pembayaran</h2><p class="text-xs text-slate-500">Sesuai jadwal pembayaran kontrak {{ $kontrak->no_kontrak }}</p></div>
        @php
            $indeks = collect($kartu['jadwal'])->search(fn ($a) => $a['status'] !== 'Lunas');
            $indeks = $indeks === false ? count($kartu['jadwal']) - 1 : $indeks;
            $potongan = array_slice($kartu['jadwal'], max(0, $indeks - 2), 5);
        @endphp
        <div class="overflow-x-auto px-6 pb-5">
            <table class="tabel">
                <thead><tr><th>Angsuran ke</th><th>Jatuh tempo</th><th class="angka">Pokok</th><th class="angka">Jasa</th><th class="angka">Jumlah</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($potongan as $a)
                        <tr><td>{{ $a['ke'] }}</td><td>{{ F::tanggal($a['jatuh_tempo'], 'd/m/Y') }}</td><td class="angka">{{ F::angka($a['pokok']) }}</td><td class="angka">{{ F::angka($a['jasa']) }}</td><td class="angka font-semibold">{{ F::angka($a['pokok'] + $a['jasa']) }}</td>
                            <td><x-status :nilai="$statusWarna[$a['status']] ?? 'Lain'">{{ $a['status'] }}</x-status></td></tr>
                    @endforeach
                </tbody>
            </table>
            <a href="{{ route('portal.kartu') }}" class="tautan mt-3 inline-block text-sm">Lihat seluruh jadwal ({{ count($kartu['jadwal']) }} angsuran)</a>
        </div>
    </section>

    <section class="mt-5 rounded-3xl bg-kertas ring-1 ring-slate-200">
        <div class="flex flex-wrap items-center justify-between gap-2 px-6 pt-5"><h2 class="font-semibold text-navy-800">Riwayat Pembayaran Angsuran</h2><a href="{{ route('portal.kartu') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-inti-600 hover:underline"><x-ikon nama="cetak" class="h-4 w-4" /> Lihat & Cetak Kartu Piutang</a></div>
        <div class="overflow-x-auto px-6 pb-5">
            <table class="tabel">
                <thead><tr><th>Tanggal</th><th class="angka">Pokok</th><th class="angka">Jasa</th><th class="angka">Jumlah</th><th>Pembayaran</th><th>Keterangan</th></tr></thead>
                <tbody>
                    @forelse ($kartu['riwayat']->filter(fn ($r) => $r['jurnal']->jenis === 'Angsuran')->reverse()->take(6) as $r)
                        <tr><td>{{ F::tanggal($r['jurnal']->tanggal, 'd/m/Y') }}</td><td class="angka">{{ F::angka($r['bayar_pokok']) }}</td><td class="angka">{{ F::angka($r['bayar_jasa']) }}</td><td class="angka font-semibold">{{ F::angka($r['bayar_pokok'] + $r['bayar_jasa'] + $r['lebih']) }}</td>
                            <td><span class="rounded-full bg-inti-50 px-2.5 py-1 text-xs font-semibold text-inti-700">{{ \Illuminate\Support\Str::of(\App\Models\Akun::find($r['rekening'])?->nama ?? '-')->replace('Bank ', '') }}</span></td>
                            <td><x-status nilai="Lunas">Angsuran tercatat</x-status></td></tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-slate-500">Belum ada pembayaran tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-5 grid gap-4 md:grid-cols-3">
        @foreach ([['1', 'Bayar ke Virtual Account', 'Transfer cicilan ke nomor VA kontrak Anda.', 'bg-navy-800'], ['2', 'Unggah bukti transfer', 'Isi tanggal, jumlah, dan bukti di menu Konfirmasi Pembayaran.', 'bg-navy-800'], ['3', 'Tunggu verifikasi', 'Staf Operasional memverifikasi, status diperbarui otomatis.', 'bg-inti-600']] as [$no, $judulLangkah, $isi, $warna])
            <div class="flex gap-4 rounded-3xl bg-navy-50 p-5">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $warna }} font-bold text-white">{{ $no }}</span>
                <div><p class="font-semibold text-navy-800">{{ $judulLangkah }}</p><p class="text-sm text-slate-600">{{ $isi }}</p></div>
            </div>
        @endforeach
    </div>
</x-layouts.mitra>

@elseif ($halaman === 'konfirmasi')
@php $belumLunas = collect($kartu['jadwal'])->filter(fn ($a) => $a['status'] !== 'Lunas'); $pilihAwal = old('angsuran_ke', $berikut['ke'] ?? null); @endphp
<x-layouts.mitra judul="Konfirmasi Pembayaran" kecil="Pengembalian Pinjaman" subjudul="Konfirmasi angsuran setelah Anda mentransfer ke Virtual Account.">
    <div class="grid gap-5 xl:grid-cols-[1fr_20rem]">
        <section class="rounded-3xl bg-kertas p-6 ring-1 ring-slate-200">
            <h2 class="text-lg font-semibold text-navy-800">Form Konfirmasi</h2>
            @if (! $p['disalurkan'] || $p['lunas'])
                <p class="mt-4 rounded-2xl bg-slate-50 p-4 text-sm text-slate-600">{{ $p['lunas'] ? 'Pinjaman Anda sudah lunas. Terima kasih.' : 'Pinjaman belum disalurkan, konfirmasi belum dapat dikirim.' }}</p>
            @else
                <form method="POST" action="{{ route('portal.konfirmasi.kirim') }}" data-judul="Kirim konfirmasi pembayaran?" data-konfirmasi="Pastikan tanggal, jumlah, dan bukti transfer sudah sesuai. Konfirmasi akan diperiksa Staf Operasional." enctype="multipart/form-data" class="mt-4 grid gap-4 md:grid-cols-2"
                      x-data="{ kirim: false, jadwal: {{ Js::from($belumLunas->mapWithKeys(fn ($a) => [$a['ke'] => F::angka($a['pokok'] + $a['jasa'] - $a['terbayar'])])) }}, ke: '{{ $pilihAwal }}', jumlah: {{ Js::from(old('jumlah', $berikut ? F::angka($berikut['sisa']) : '')) }}, namaFile: '' }"
                      x-on:submit="kirim = true">
                    @csrf
                    <input type="hidden" name="token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <div><label class="mb-1.5 block text-sm font-semibold text-slate-700">No Kontrak</label><input value="{{ $kontrak->no_kontrak }}" readonly class="block min-h-11 w-full rounded-xl border-0 bg-slate-100 px-3.5 text-sm text-slate-600 ring-1 ring-slate-200"></div>
                    <div>
                        <label for="f-ke" class="mb-1.5 block text-sm font-semibold text-slate-700">Angsuran ke</label>
                        <select id="f-ke" name="angsuran_ke" x-model="ke" x-on:change="jumlah = jadwal[ke] ?? jumlah" required class="block min-h-11 w-full rounded-xl border-0 bg-kertas px-3.5 text-sm ring-1 ring-slate-300">
                            @foreach ($belumLunas as $a)<option value="{{ $a['ke'] }}" @selected((string) $pilihAwal === (string) $a['ke'])>{{ $a['ke'] }} · jatuh tempo {{ F::tanggal($a['jatuh_tempo'], 'd/m/Y') }}{{ $a['status'] === 'Tertunggak' ? ' (tertunggak)' : '' }}</option>@endforeach
                        </select>
                    </div>
                    <x-field name="tanggal_bayar" label="Tanggal Transfer" jenis="date" wajib :value="now()->toDateString()" :max="now()->toDateString()" />
                    <div>
                        <label for="f-jumlah" class="mb-1.5 block text-sm font-semibold text-slate-700">Jumlah Dibayar (Rp)</label>
                        <input id="f-jumlah" name="jumlah" x-model="jumlah" inputmode="decimal" required class="block min-h-11 w-full rounded-xl border-0 px-3.5 text-sm tabular-nums ring-1 {{ $errors->has('jumlah') ? 'ring-inti-500' : 'ring-slate-300' }}">
                        <p class="mt-1.5 text-xs text-slate-500" x-text="'Tagihan angsuran ke-' + ke + ': Rp ' + (jadwal[ke] ?? '-')"></p>
                    </div>
                    <div class="md:col-span-2"><label class="mb-1.5 block text-sm font-semibold text-slate-700">Ditransfer ke</label><input value="VA {{ $vaTampil }}" readonly class="block min-h-11 w-full rounded-xl border-0 bg-slate-100 px-3.5 text-sm text-slate-600 ring-1 ring-slate-200"></div>
                    <x-field name="nama_pengirim" label="Nama pemilik rekening (bila beda)" class="md:col-span-2" />
                    <div class="md:col-span-2">
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">Bukti Transfer</label>
                        <label class="flex cursor-pointer flex-wrap items-center gap-4 rounded-2xl border-2 border-dashed {{ $errors->has('bukti') ? 'border-inti-400' : 'border-slate-300' }} bg-slate-50 p-5 hover:border-navy-400">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-navy-50 text-navy-700"><x-ikon nama="unduh" /></span>
                            <span class="flex-1"><span class="block text-sm font-semibold text-slate-800" x-text="namaFile || 'Unggah foto atau PDF bukti transfer'"></span><span class="text-xs text-slate-500">JPG, PNG, atau PDF · maks. 2 MB</span></span>
                            <input type="file" name="bukti" accept=".jpg,.jpeg,.png,.pdf" required class="sr-only" x-on:change="namaFile = $event.target.files[0]?.name ?? ''">
                            <span class="rounded-lg bg-kertas px-3 py-1.5 text-xs font-semibold ring-1 ring-slate-300">Pilih file</span>
                        </label>
                        @error('bukti')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                    </div>
                    <x-field name="catatan" label="Catatan (opsional)" jenis="textarea" baris="3" class="md:col-span-2" />
                    <div class="flex gap-3 md:col-span-2">
                        <button type="submit" x-bind:disabled="kirim" class="inline-flex min-h-12 items-center gap-2 rounded-xl bg-inti-600 px-6 text-sm font-semibold text-white hover:bg-inti-700 disabled:opacity-60"><x-ikon nama="unduh" class="h-4 w-4" /> Kirim Konfirmasi</button>
                        <a href="{{ route('portal.index') }}" class="inline-flex min-h-12 items-center rounded-xl px-6 text-sm font-semibold text-navy-800 ring-1 ring-slate-300 hover:bg-slate-50">Batal</a>
                    </div>
                </form>
            @endif
        </section>
        <div class="space-y-5">
            <section class="rounded-3xl bg-navy-800 p-6 text-white">
                <p class="text-sm text-navy-200">Nomor Virtual Account</p>
                <p class="mt-2 text-2xl font-bold tabular-nums">{{ $vaTampil }}</p>
                <p class="mt-2 text-sm text-navy-200">Gunakan nomor ini setiap membayar angsuran kontrak {{ $kontrak->no_kontrak }}.</p>
            </section>
            <section class="rounded-3xl bg-kertas p-6 ring-1 ring-slate-200">
                <h3 class="font-semibold text-navy-800">Langkah konfirmasi</h3>
                <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm text-slate-600">
                    <li>Transfer angsuran ke Virtual Account di atas.</li>
                    <li>Isi angsuran ke, tanggal, dan jumlah transfer.</li>
                    <li>Unggah bukti transfer, lalu kirim.</li>
                    <li>Staf Operasional mencocokkan dengan mutasi VA dan memverifikasi.</li>
                </ol>
            </section>
        </div>
    </div>

    <section class="mt-5 rounded-3xl bg-kertas ring-1 ring-slate-200">
        <div class="flex flex-wrap items-center justify-between gap-2 px-6 pt-5"><h2 class="font-semibold text-navy-800">Riwayat Konfirmasi</h2><p class="text-xs text-slate-500">Status diperbarui setelah diverifikasi Staf Operasional</p></div>
        <div class="overflow-x-auto px-6 pb-5">
            <table class="tabel">
                <thead><tr><th>Tanggal</th><th>Angsuran ke</th><th class="angka">Jumlah</th><th>Bukti</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($konfirmasi as $k)
                        <tr>
                            <td>{{ F::tanggal($k->tanggal_bayar, 'd/m/Y') }}</td><td>{{ $k->angsuran_ke ?? '–' }}</td><td class="angka font-semibold">{{ F::angka($k->jumlah) }}</td>
                            <td><a href="{{ route('portal.bukti', $k) }}" target="_blank" class="font-semibold text-inti-600 hover:underline">Lihat</a></td>
                            <td><x-status :nilai="$k->status === 'Diterima' ? 'Lunas' : $k->status">{{ $statusKonfirmasi[$k->status] }}{{ $k->status === 'Ditolak' && $k->alasan_tolak ? ' · '.$k->alasan_tolak : '' }}</x-status></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-slate-500">Belum ada konfirmasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.mitra>

@elseif ($halaman === 'kartu')
<x-layouts.mitra judul="Kartu Piutang" kecil="Pengembalian Pinjaman" subjudul="Rincian pinjaman, pembayaran, dan jadwal angsuran Anda.">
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
<x-layouts.mitra judul="Kritik & Saran" kecil="Layanan" subjudul="Sampaikan kritik, saran, atau pertanyaan untuk Unit TJSL PT INTI.">
    <div class="grid gap-5 xl:grid-cols-[1fr_1fr]">
        <section class="rounded-3xl bg-kertas p-6 ring-1 ring-slate-200">
            <h2 class="font-semibold text-navy-800">Kirim kritik & saran</h2>
            <form method="POST" action="{{ route('portal.kritik.kirim') }}" class="mt-4 space-y-4" x-data="{ kirim: false }" x-on:submit="kirim = true">
                @csrf
                <x-field name="isi" label="Isi pesan" jenis="textarea" baris="6" wajib placeholder="Tuliskan kritik, saran, atau pertanyaan Anda" />
                <button type="submit" x-bind:disabled="kirim" class="inline-flex min-h-12 items-center gap-2 rounded-xl bg-inti-600 px-6 text-sm font-semibold text-white hover:bg-inti-700 disabled:opacity-60"><x-ikon nama="kirim" class="h-4 w-4" /> Kirim</button>
            </form>
        </section>
        <section class="rounded-3xl bg-kertas p-6 ring-1 ring-slate-200">
            <h2 class="font-semibold text-navy-800">Pesan Anda</h2>
            <div class="mt-4 space-y-3">
                @forelse ($kritik as $k)
                    <div class="rounded-2xl bg-slate-50 p-4 text-sm">
                        <div class="flex items-center justify-between"><p class="text-xs text-slate-500">{{ F::tanggal($k->created_at, 'd M Y H:i') }}</p><x-status :nilai="$k->status" /></div>
                        <p class="mt-2 whitespace-pre-line">{{ $k->isi }}</p>
                        @if ($k->tanggapan)<div class="mt-3 rounded-xl bg-kertas p-3 text-navy-800 ring-1 ring-slate-200"><p class="text-xs font-semibold">Tanggapan Unit TJSL</p><p class="whitespace-pre-line">{{ $k->tanggapan }}</p></div>@endif
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada pesan.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-layouts.mitra>
@endif
