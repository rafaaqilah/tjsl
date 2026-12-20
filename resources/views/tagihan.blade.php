@php use App\Support\Fungsi; @endphp
@isset($cetak)
{{-- Cetak surat tagih --}}
@php $ttd = config('tjsl.penandatangan'); @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Surat Tagih {{ $cetak->nomor_surat }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-200 font-sans print:bg-kertas">
    <div class="mx-auto flex max-w-[210mm] justify-end gap-2 py-4 print:hidden">
        <x-tombol :href="route('tagihan', ['tab' => 'surat'])" varian="sekunder" ikon="kembali">Kembali</x-tombol>
        <x-tombol type="button" ikon="cetak" onclick="window.print()">Cetak surat</x-tombol>
    </div>
    <article class="mx-auto min-h-[297mm] max-w-[210mm] bg-kertas px-[20mm] py-[18mm] text-[13px] leading-relaxed text-slate-900 shadow-lg print:shadow-none">
        <header class="flex items-center gap-4 border-b-4 border-double border-navy-800 pb-4">
            <x-logo class="!h-16 !w-16 ring-1 ring-slate-200" />
            <div>
                <p class="text-lg font-bold text-navy-800">PT INDUSTRI TELEKOMUNIKASI INDONESIA (PERSERO)</p>
                <p class="font-semibold">Unit Tanggung Jawab Sosial dan Lingkungan (TJSL)</p>
                <p class="text-xs text-slate-600">[ISI: alamat kantor Unit TJSL] · Bandung</p>
            </div>
        </header>

        <div class="mt-6 flex justify-between">
            <table>
                <tr><td class="pr-3">Nomor</td><td>: {{ $cetak->nomor_surat }}</td></tr>
                <tr><td class="pr-3">Lampiran</td><td>: 1 (satu) lembar rincian</td></tr>
                <tr><td class="pr-3">Perihal</td><td>: <strong>Surat Tagihan Angsuran{{ $cetak->surat_ke > 1 ? ' ke-'.$cetak->surat_ke : '' }}</strong></td></tr>
            </table>
            <p>Bandung, {{ Fungsi::tanggal($cetak->tanggal, 'd F Y') }}</p>
        </div>

        <div class="mt-6">
            <p>Kepada Yth.</p>
            <p class="font-semibold">Sdr/i. {{ $kontrak->nama_mitra }}</p>
            <p>{{ $kontrak->nama_usaha }}</p>
            <p>{{ $kontrak->alamat }}</p>
            <p>{{ $kontrak->kabupaten }}, {{ $kontrak->provinsi }}</p>
        </div>

        <div class="mt-6 space-y-3 text-justify">
            <p>Dengan hormat,</p>
            <p>Berdasarkan catatan kami, pinjaman Program Pendanaan Usaha Mikro dan Kecil (PUMK) atas nama Saudara/i dengan nomor kontrak <strong>{{ $kontrak->no_kontrak }}</strong>
                per tanggal {{ Fungsi::tanggal($cetak->tanggal, 'd F Y') }} memiliki tunggakan angsuran sebagai berikut:</p>
            <table class="w-full border border-slate-400">
                <tbody>
                    <tr class="border-b border-slate-300"><td class="px-3 py-1.5">Pinjaman pokok + jasa</td><td class="px-3 py-1.5 text-right tabular-nums">{{ Fungsi::rupiah($posisi['pinjaman_jumlah']) }}</td></tr>
                    <tr class="border-b border-slate-300"><td class="px-3 py-1.5">Angsuran per bulan</td><td class="px-3 py-1.5 text-right tabular-nums">{{ Fungsi::rupiah($kontrak->angsuran_bulanan) }}</td></tr>
                    <tr class="border-b border-slate-300"><td class="px-3 py-1.5">Sisa pinjaman (pokok + jasa)</td><td class="px-3 py-1.5 text-right tabular-nums">{{ Fungsi::rupiah($posisi['saldo_jumlah']) }}</td></tr>
                    <tr class="border-b border-slate-300"><td class="px-3 py-1.5">Jumlah angsuran tertunggak</td><td class="px-3 py-1.5 text-right">{{ $posisi['bulan_tunggak'] }} bulan (terlambat {{ $cetak->telat }} hari)</td></tr>
                    <tr class="font-bold"><td class="px-3 py-1.5">Tunggakan yang harus dibayar</td><td class="px-3 py-1.5 text-right tabular-nums">{{ Fungsi::rupiah($cetak->tunggakan) }}</td></tr>
                </tbody>
            </table>
            <p>Sehubungan dengan hal tersebut, kami mohon Saudara/i segera melunasi tunggakan di atas melalui Virtual Account BRI (BRIVA) TJSL PT INTI
                nomor <strong>{{ $kontrak->no_briva ?? '[ISI: nomor BRIVA]' }}</strong>, lalu mengirim konfirmasi pembayaran melalui Portal Mitra Binaan
                atau menghubungi Unit TJSL.</p>
            <p>Apabila Saudara/i telah melakukan pembayaran, mohon abaikan surat ini. Atas perhatian dan kerja samanya kami ucapkan terima kasih.</p>
        </div>

        <div class="mt-12 flex justify-end">
            <div class="w-64 text-center">
                <p>{{ $ttd['jabatan'] }}</p>
                <div class="h-20"></div>
                <p class="font-semibold underline">{{ $ttd['nama'] }}</p>
                <p>NIP. {{ $ttd['nip'] }}</p>
            </div>
        </div>
        <p class="mt-10 text-[11px] text-slate-500">Kolektibilitas saat surat diterbitkan: {{ $cetak->kolektibilitas }}. Surat dibuat oleh SI TJSL.</p>
    </article>
</body>
</html>
@elseif (isset($formCatat))
<x-layouts.app judul="Catat Penagihan" :subjudul="$kontrak->no_kontrak.' · '.$kontrak->nama_mitra.' · '.$kontrak->kabupaten">
    <div class="mb-6"><x-tombol :href="route('tagihan')" varian="sekunder" ikon="kembali">Kembali ke daftar tunggakan</x-tombol></div>
    <div class="grid gap-6 xl:grid-cols-3">
        <x-kartu judul="Catat penagihan" keterangan="Hasil menghubungi Mitra Binaan lewat WhatsApp, telepon, atau kunjungan" class="xl:col-span-2">
            <form method="POST" action="{{ route('tagihan.catat') }}" enctype="multipart/form-data" class="grid gap-4 md:grid-cols-2" data-judul="Simpan catatan penagihan?" data-konfirmasi="Catatan akan tampil di monitoring penagihan dan riwayat kartu piutang."
                  x-data="{ cara: {{ Js::from(old('cara', 'WhatsApp')) }} }">
                @csrf
                <input type="hidden" name="no_kontrak" value="{{ $kontrak->no_kontrak }}">
                <x-field name="cara" label="Cara penagihan" jenis="select" wajib :kosong="false" :opsi="['WhatsApp' => 'WhatsApp', 'Telepon' => 'Telepon', 'Kunjungan' => 'Kunjungan']" x-model="cara" />
                <x-field name="tanggal" label="Tanggal" jenis="date" wajib :value="now()->toDateString()" :max="now()->toDateString()" />
                <x-field name="hasil" label="Hasil / tanggapan mitra" class="md:col-span-2" placeholder="mis. dibaca, janji transfer minggu ini" />
                <x-unggah-bukti class="md:col-span-2" wajib="cara === 'Kunjungan' || cara === 'Surat'"
                    bantuan="({ WhatsApp: 'Unggah tangkapan layar percakapan', Telepon: 'Unggah tangkapan layar log panggilan (opsional)', Surat: 'Unggah scan/foto surat tagihan yang dikirim', Kunjungan: 'Unggah foto kunjungan atau berita acara' })[cara] || ''" />
                <x-field name="janji_bayar" label="Janji bayar (opsional)" jenis="date" />
                <div class="flex items-end justify-end gap-3"><x-tombol :href="route('tagihan')" varian="sekunder">Batal</x-tombol><x-tombol type="submit" ikon="centang">Simpan</x-tombol></div>
            </form>
        </x-kartu>
        <x-kartu judul="Posisi saat ini">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Kolektibilitas</dt><dd><x-status :nilai="$posisi['kolektibilitas']" /></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Tunggakan</dt><dd class="font-semibold text-inti-700">{{ Fungsi::rupiah($posisi['tunggakan']) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Angsuran tertunggak</dt><dd>{{ $posisi['bulan_tunggak'] }} bulan · {{ $posisi['telat'] }} hari</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Telepon</dt><dd>{{ $kontrak->no_telp ?? '–' }}</dd></div>
            </dl>
            <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">Riwayat terakhir</p>
            <ul class="mt-2 space-y-1 text-sm">
                @forelse ($riwayatKontrak as $r)
                    <li class="flex items-start justify-between gap-2"><span>{{ Fungsi::tanggal($r->tanggal) }} · {{ $r->cara }}@if ($r->hasil) · <span class="text-slate-500">{{ $r->hasil }}</span>@endif</span><x-lampiran-bukti :bukti="$r->bukti" /></li>
                @empty
                    <li class="text-slate-500">Belum ada.</li>
                @endforelse
            </ul>
        </x-kartu>
    </div>
</x-layouts.app>
@else
@php
    $ops = auth()->user()->punyaPeran('Staf Operasional');
    $aturan = config('tjsl.penagihan');
    $saran = fn ($bulan) => $bulan > $aturan['kunjungan_lebih_dari_bulan'] ? 'Kunjungan' : ($bulan >= $aturan['surat_mulai_bulan'] ? 'Surat tagih' : 'WhatsApp / telepon');
@endphp
<x-layouts.app judul="Tunggakan & Surat Tagih" subjudul="Monitoring penagihan: WhatsApp, telepon, kunjungan, dan surat tagih yang diterbitkan">
    <div class="mb-6 flex flex-wrap gap-2">
        @foreach (['tunggakan' => 'Mitra menunggak ('.$menunggak->count().')', 'surat' => 'Surat tagih diterbitkan', 'riwayat' => 'Riwayat penagihan'] as $kunci => $label)
            <a href="{{ route('tagihan', ['tab' => $kunci]) }}" @class(['inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-semibold ring-1', 'bg-navy-800 text-white ring-navy-800' => $tab === $kunci, 'bg-kertas text-navy-800 ring-slate-300 hover:bg-slate-50' => $tab !== $kunci])>{{ $label }}</a>
        @endforeach
    </div>

    @if ($tab === 'tunggakan')
        <x-kartu rapat>
            <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-slate-100 px-6 py-4">
                <input type="hidden" name="tab" value="tunggakan">
                <x-field name="cari" label="Cari NK / nama" :value="$filter['cari'] ?? null" class="w-48" />
                <x-pilih-wilayah :provinsi="$filter['provinsi'] ?? null" :kabupaten="$filter['kabupaten'] ?? null" :wajib="false" kosong="Semua" />
                <x-field name="kolektibilitas" label="Kategori" jenis="select" kosong="Semua" :value="$filter['kolektibilitas'] ?? null" :opsi="array_combine($k = array_keys(config('tjsl.kolektibilitas')), $k)" class="w-40" />
                <x-tombol-filter />
            </form>
            <div class="divide-y divide-slate-100">
                @forelse ($menunggak as $b)
                    @php
                        [$k, $p] = [$b['kontrak'], $b['posisi']];
                        $log = $terakhir[$k->no_kontrak] ?? collect();
                        $terakhirKontak = $log->whereIn('cara', ['WhatsApp', 'Telepon', 'Kunjungan'])->first();
                        $suratTerakhir = $log->where('cara', 'Surat')->first();
                    @endphp
                    <div class="grid gap-4 px-6 py-4 xl:grid-cols-[1.3fr_1fr_1.4fr]">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a class="tautan" href="{{ route('kartu-piutang', ['kontrak' => $k->no_kontrak]) }}">{{ $k->no_kontrak }} · {{ $k->nama_mitra }}</a>
                                <x-status :nilai="$p['kolektibilitas']" />
                            </div>
                            <p class="text-xs text-slate-500">{{ $k->kabupaten }}, {{ $k->provinsi }} · {{ $k->no_telp ?? 'tanpa telepon' }}</p>
                            <p class="mt-2 text-sm">Tunggakan <strong class="tabular-nums text-inti-700">{{ Fungsi::rupiah($p['tunggakan']) }}</strong> · {{ $p['bulan_tunggak'] }} bulan · telat {{ $p['telat'] }} hari</p>
                            <p class="text-xs text-slate-500">Saran tindakan: <strong>{{ $saran($p['bulan_tunggak']) }}</strong></p>
                        </div>
                        <div class="text-sm">
                            <p class="text-xs uppercase tracking-wide text-slate-500">Kontak terakhir</p>
                            @if ($terakhirKontak)
                                <p><strong>{{ $terakhirKontak->cara }}</strong> · {{ Fungsi::tanggal($terakhirKontak->tanggal) }} <span class="text-xs text-slate-500">({{ $terakhirKontak->tanggal->diffForHumans() }})</span></p>
                                @if ($terakhirKontak->hasil)<p class="text-xs text-slate-600">{{ $terakhirKontak->hasil }}</p>@endif
                                @if ($terakhirKontak->janji_bayar)<p class="text-xs text-emerald-700">Janji bayar {{ Fungsi::tanggal($terakhirKontak->janji_bayar) }}</p>@endif
                            @else
                                <p class="text-inti-700">Belum pernah dihubungi</p>
                            @endif
                            <p class="mt-1 text-xs text-slate-500">Surat terakhir:
                                @if ($suratTerakhir)<a class="tautan" href="{{ route('tagihan.cetak', $suratTerakhir) }}">{{ $suratTerakhir->nomor_surat }}</a> ({{ Fungsi::tanggal($suratTerakhir->tanggal) }})@else belum ada @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap content-start items-start gap-2">
                            @if ($ops)
                                <x-tombol :href="route('tagihan.form', $k)" varian="sekunder" kecil ikon="ubah">Catat penagihan</x-tombol>
                                <form method="POST" action="{{ route('tagihan.surat') }}" data-judul="Terbitkan surat tagih?" data-konfirmasi="Surat tagih bernomor akan dibuat untuk {{ $k->nama_mitra }} ({{ $k->no_kontrak }})." data-tombol="Ya, terbitkan" x-data="{ kirim: false }" x-on:submit="kirim = true">@csrf
                                    <input type="hidden" name="no_kontrak" value="{{ $k->no_kontrak }}"><input type="hidden" name="tanggal" value="{{ now()->toDateString() }}">
                                    <x-tombol type="submit" varian="bahaya" kecil ikon="surat" x-bind:disabled="kirim">Terbitkan surat tagih</x-tombol>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="px-6 py-10 text-center text-slate-500">Tidak ada Mitra Binaan yang menunggak.</p>
                @endforelse
            </div>
        </x-kartu>
    @elseif ($tab === 'surat')
        @php $opsSurat = auth()->user()->punyaPeran('Staf Operasional'); @endphp
        <x-kartu rapat judul="Surat tagih yang diterbitkan">
            <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>Nomor surat</th><th>Tanggal</th><th>NK</th><th>Mitra</th><th>Surat ke</th><th class="angka">Tunggakan</th><th class="angka">Telat</th><th>Kolektibilitas</th><th>Bukti</th><th class="aksi">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($suratTerbit as $s)
                        <tr>
                            <td class="font-mono text-xs font-semibold">{{ $s->nomor_surat }}</td>
                            <td class="whitespace-nowrap">{{ Fungsi::tanggal($s->tanggal) }}</td>
                            <td>{{ $s->no_kontrak }}</td>
                            <td>{{ $s->kontrak->nama_mitra }}<p class="text-xs text-slate-500">{{ $s->kontrak->kabupaten }}</p></td>
                            <td>{{ $s->surat_ke }}</td>
                            <td class="angka">{{ Fungsi::angka($s->tunggakan) }}</td>
                            <td class="angka">{{ $s->telat }} hr</td>
                            <td><x-status :nilai="$s->kolektibilitas" /></td>
                            <td class="whitespace-nowrap">@if ($s->bukti->isNotEmpty())<x-lampiran-bukti :bukti="$s->bukti" />@else<x-status nilai="Menunggu">Belum ada bukti</x-status>@endif</td>
                            <td class="aksi" x-data="{ unggah: {{ (int) old('id_bukti') === $s->id ? 'true' : 'false' }} }">
                                <div class="rp-aksi">
                                    <x-tombol :href="route('tagihan.cetak', $s)" varian="sekunder" kecil ikon="cetak">Cetak</x-tombol>
                                    @if ($opsSurat && $s->bukti->count() < \App\Http\Requests\CatatPenagihanRequest::MAKS_FILE)
                                        <x-tombol type="button" varian="sekunder" kecil ikon="tambah" x-on:click="unggah = true">Unggah bukti</x-tombol>
                                    @endif
                                </div>
                                @if ($opsSurat)
                                    <div x-show="unggah" x-cloak class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto p-4" style="background: rgba(15, 23, 42, .55); white-space: normal; text-align: left" x-on:click.self="unggah = false" x-on:keydown.escape.window="unggah = false">
                                        <div class="w-full rounded-3xl bg-white shadow-2xl" style="max-width: 560px; margin: 3rem 0" role="dialog" aria-modal="true">
                                            <div class="border-b border-slate-100 px-6 py-4">
                                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Unggah bukti surat tagih</p>
                                                <p class="text-base font-bold text-navy-800">{{ $s->nomor_surat }} · {{ $s->kontrak->nama_mitra }}</p>
                                            </div>
                                            <form method="POST" action="{{ route('tagihan.bukti.unggah', $s) }}" enctype="multipart/form-data" class="p-6" style="display:block" data-tanpa-konfirmasi x-data="{ kirim: false }" x-on:submit="kirim = true">
                                                @csrf
                                                <input type="hidden" name="id_bukti" value="{{ $s->id }}">
                                                <x-unggah-bukti label="Bukti surat tagih" wajib="true" :sudah-ada="$s->bukti->count()" bantuan="'Unggah scan/foto surat tagihan yang dikirim'" />
                                                <div class="mt-5 flex justify-end gap-3">
                                                    <x-tombol type="button" varian="sekunder" x-on:click="unggah = false">Batal</x-tombol>
                                                    <x-tombol type="submit" ikon="centang" x-bind:disabled="kirim">Simpan bukti</x-tombol>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="py-10 text-center text-slate-500">Belum ada surat tagih yang diterbitkan.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
            <div class="px-6 py-4">{{ $suratTerbit->links() }}</div>
        </x-kartu>
    @else
        <x-kartu rapat judul="Riwayat penagihan">
            <table class="tabel">
                <thead><tr><th>Tanggal</th><th>Cara</th><th>NK</th><th>Mitra</th><th class="angka">Tunggakan</th><th>Hasil</th><th>Janji bayar</th><th>Petugas</th></tr></thead>
                <tbody>
                    @forelse ($riwayat as $r)
                        <tr>
                            <td class="whitespace-nowrap">{{ Fungsi::tanggal($r->tanggal) }}</td>
                            <td>{{ $r->cara }}@if ($r->nomor_surat)<p class="font-mono text-xs"><a class="tautan" href="{{ route('tagihan.cetak', $r) }}">{{ $r->nomor_surat }}</a></p>@endif</td>
                            <td>{{ $r->no_kontrak }}</td>
                            <td>{{ $r->kontrak->nama_mitra }}</td>
                            <td class="angka">{{ Fungsi::angka($r->tunggakan) }}</td>
                            <td class="max-w-64 text-xs">{{ $r->hasil ?? '–' }}@if ($r->bukti->isNotEmpty())<div class="mt-1"><x-lampiran-bukti :bukti="$r->bukti" /></div>@endif</td>
                            <td class="whitespace-nowrap">{{ $r->janji_bayar ? Fungsi::tanggal($r->janji_bayar) : '–' }}</td>
                            <td class="text-xs text-slate-500">{{ $r->pembuat?->nama }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-10 text-center text-slate-500">Belum ada riwayat penagihan.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="px-6 py-4">{{ $riwayat->links() }}</div>
        </x-kartu>
    @endif
</x-layouts.app>
@endisset
