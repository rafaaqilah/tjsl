@php use App\Support\Fungsi; @endphp
<x-layouts.app judul="Entry Cicilan" subjudul="Uang masuk dari Mitra Binaan langsung menjadi jurnal angsuran dan masuk kartu piutang">
    @if (($halaman ?? 'daftar') === 'form')
    @php
        $ubah = $ubah ?? null;
        $refLama = $ubah && str_starts_with((string) $ubah->referensi, 'mutasi:') ? substr($ubah->referensi, 7) : null;
        $awal = [
            'no_kontrak' => old('no_kontrak', $ubah?->no_kontrak ?? $pilihKontrak),
            'jumlah' => old('jumlah', $ubah ? Fungsi::angka($bagianLama['jumlah']) : null),
            'tanggal' => old('tanggal', $ubah?->tanggal?->toDateString() ?? now()->toDateString()),
        ];
    @endphp
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <x-tombol :href="route('cicilan')" varian="sekunder" ikon="kembali">Kembali ke daftar cicilan</x-tombol>
        @if ($ubah)<x-status nilai="Menunggu">Mengubah cicilan {{ $ubah->no_bukti }}</x-status>@endif
    </div>

    {{-- Dua kolom: form di kiri (2/3), ringkasan kontrak di kanan (1/3). Di layar kecil bertumpuk. --}}
    <div class="grid items-start gap-6 xl:grid-cols-3"
         x-data="entryCicilan('{{ route('cicilan.rincian') }}', {{ Js::from($awal['no_kontrak']) }}, {{ Js::from($awal['jumlah']) }}, {{ Js::from($awal['tanggal']) }}, {{ (int) $ubah?->id }})"
         x-init="periksa()">
        <x-kartu :judul="$ubah ? 'Ubah cicilan '.$ubah->no_bukti : 'Entry cicilan'" keterangan="Pembagian otomatis: jasa → pokok tertunggak → angsuran berikutnya → kelebihan bayar" class="xl:col-span-2">
            <form method="POST" action="{{ $ubah ? route('cicilan.ubah', $ubah) : route('cicilan.simpan') }}"
                  data-judul="{{ $ubah ? 'Simpan perubahan cicilan?' : 'Simpan cicilan?' }}"
                  data-konfirmasi="{{ $ubah ? 'Jurnal '.$ubah->no_bukti.' akan dihitung ulang. Kartu piutang, buku besar, neraca saldo, dan laporan ikut berubah.' : 'Cicilan akan langsung dicatat sebagai jurnal angsuran dan masuk kartu piutang. Pastikan kontrak, tanggal, dan jumlah sudah benar.' }}"
                  x-on:submit="kirim = true" class="space-y-5">
                @csrf
                @if ($ubah) @method('PUT') @else <input type="hidden" name="token" value="{{ (string) \Illuminate\Support\Str::uuid() }}"> @endif
                <div class="grid gap-x-5 gap-y-4 md:grid-cols-2 2xl:grid-cols-3">
                    <div class="md:col-span-2 2xl:col-span-1">
                        <label for="f-kontrak" class="mb-1.5 block text-sm font-medium text-slate-700">Nomor kontrak <span class="text-inti-600">*</span></label>
                        <input id="f-kontrak" name="no_kontrak" list="daftar-kontrak" x-model="kontrak" x-on:change="periksa()" required autocomplete="off" placeholder="Ketik nomor kontrak atau nama"
                               @if ($errors->has('no_kontrak')) aria-invalid="true" @endif
                               class="block min-h-11 w-full rounded-xl border-0 px-3.5 text-sm shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-navy-600">
                        @error('no_kontrak')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                        <datalist id="daftar-kontrak">
                            @foreach ($pilihanKontrak as $k)<option value="{{ $k->no_kontrak }}">{{ $k->nama_mitra }} · {{ $k->kabupaten }} · {{ Fungsi::rupiah($k->angsuran_bulanan) }}/bln</option>@endforeach
                        </datalist>
                    </div>
                    <x-field name="tanggal" label="Tanggal bayar" jenis="date" wajib :value="$awal['tanggal']" x-model="tanggal" x-on:change="periksa()" :max="now()->toDateString()" />
                    <div>
                        <label for="f-jumlah" class="mb-1.5 block text-sm font-medium text-slate-700">Jumlah dibayar <span class="text-inti-600">*</span></label>
                        <input id="f-jumlah" name="jumlah" x-model="jumlah" x-on:input.debounce.400ms="periksa()" inputmode="numeric" autocomplete="off" data-uang required placeholder="0"
                               @if ($errors->has('jumlah')) aria-invalid="true" @endif
                               class="block min-h-11 w-full rounded-xl border-0 px-3.5 text-right text-lg font-semibold tabular-nums shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-navy-600">
                        @error('jumlah')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                    </div>
                    <x-field name="referensi" label="No. referensi / mutasi bank" :value="$refLama" hint="Mencegah transaksi bank yang sama tercatat dua kali" class="md:col-span-2 2xl:col-span-1" />
                    <x-field name="keterangan" label="Keterangan" :value="$ubah?->keterangan" class="md:col-span-2" placeholder="Opsional" />
                </div>

                <div class="rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200">
                    <label class="flex min-h-9 items-center gap-2 text-sm font-medium text-slate-700">
                        <input type="checkbox" name="manual" value="1" x-model="manual" @checked(old('manual')) class="h-5 w-5 rounded border-slate-300"> Atur pokok dan jasa sendiri
                    </label>
                    <div x-show="manual" x-cloak class="mt-3 grid gap-4 md:grid-cols-2">
                        <x-field name="pokok" label="Pokok" jenis="uang" :value="$ubah ? $bagianLama['pokok'] : null" />
                        <x-field name="jasa" label="Jasa" jenis="uang" :value="$ubah ? $bagianLama['jasa'] : null" hint="Sisa dari jumlah dicatat sebagai kelebihan bayar" />
                    </div>
                </div>

                <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
                    <x-tombol :href="route('cicilan')" varian="sekunder">Batal</x-tombol>
                    <x-tombol type="submit" ikon="centang" x-bind:disabled="kirim || (info && !info.disalurkan)">{{ $ubah ? 'Simpan perubahan' : 'Simpan cicilan & buat jurnal' }}</x-tombol>
                </div>
            </form>
        </x-kartu>

        {{-- Ringkasan kontrak dan pratinjau pembagian, mengikuti isian di kiri --}}
        <div class="space-y-6 xl:sticky xl:top-28">
            <x-kartu judul="Ringkasan kontrak" keterangan="Posisi pada tanggal bayar">
                <div x-show="!info" class="flex flex-col items-center py-6 text-center text-sm text-slate-500">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-navy-50 text-navy-700"><x-ikon nama="kontrak" class="h-6 w-6" /></span>
                    <p class="mt-3">Pilih nomor kontrak untuk melihat saldo, tunggakan, dan pembagian cicilan.</p>
                </div>
                <div x-show="info" x-cloak class="space-y-4 text-sm">
                    <div>
                        <p class="text-base font-semibold text-navy-800" x-text="info?.nama"></p>
                        <p class="text-slate-500" x-text="info?.wilayah"></p>
                        <span class="mt-2 inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 ring-1 ring-slate-200" x-text="info?.kolektibilitas + (info?.telat ? ' · telat ' + info.telat + ' hari' : '')"></span>
                    </div>
                    <p x-show="info && !info.disalurkan" class="rounded-xl bg-inti-50 p-3 text-inti-700">Kontrak ini belum disalurkan, cicilan belum bisa dicatat.</p>
                    <dl class="divide-y divide-slate-100 rounded-xl ring-1 ring-slate-200">
                        <div class="flex justify-between px-3 py-2"><dt class="text-slate-500">Angsuran/bln</dt><dd class="font-semibold tabular-nums" x-text="info?.angsuran_bulanan"></dd></div>
                        <div class="flex justify-between px-3 py-2"><dt class="text-slate-500">Saldo pokok</dt><dd class="font-semibold tabular-nums" x-text="info?.saldo_pokok"></dd></div>
                        <div class="flex justify-between px-3 py-2"><dt class="text-slate-500">Saldo jasa</dt><dd class="font-semibold tabular-nums" x-text="info?.saldo_jasa"></dd></div>
                        <div class="flex justify-between px-3 py-2"><dt class="text-slate-500">Tunggakan</dt><dd class="font-semibold tabular-nums text-inti-700" x-text="info?.tunggakan"></dd></div>
                    </dl>
                </div>
            </x-kartu>

            <x-kartu judul="Pembagian cicilan" keterangan="Dihitung otomatis dari jumlah dibayar" x-show="info?.bagian && !manual" x-cloak>
                <div class="grid grid-cols-3 gap-3">
                    <div class="rounded-xl bg-navy-50 p-3"><p class="text-xs text-slate-500">Jasa</p><p class="mt-1 font-bold tabular-nums text-navy-800" x-text="info?.bagian?.jasa"></p></div>
                    <div class="rounded-xl bg-navy-50 p-3"><p class="text-xs text-slate-500">Pokok</p><p class="mt-1 font-bold tabular-nums text-navy-800" x-text="info?.bagian?.pokok"></p></div>
                    <div class="rounded-xl bg-navy-50 p-3"><p class="text-xs text-slate-500">Lebih bayar</p><p class="mt-1 font-bold tabular-nums text-navy-800" x-text="info?.bagian?.lebih"></p></div>
                </div>
            </x-kartu>

            @if ($ubah)
                <x-kartu judul="Data sebelum diubah" :keterangan="$ubah->no_bukti.' · '.Fungsi::tanggal($ubah->tanggal)">
                    <dl class="space-y-1.5 text-sm">
                        <div class="flex justify-between"><dt class="text-slate-500">Kontrak</dt><dd class="font-semibold">{{ $ubah->no_kontrak }} · {{ $ubah->kontrak?->nama_mitra }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">Jumlah</dt><dd class="font-semibold tabular-nums">{{ Fungsi::rupiah($bagianLama['jumlah']) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">Pokok / jasa</dt><dd class="tabular-nums">{{ Fungsi::angka($bagianLama['pokok']) }} / {{ Fungsi::angka($bagianLama['jasa']) }}</dd></div>
                        @if ($bagianLama['lebih'])<div class="flex justify-between"><dt class="text-slate-500">Lebih bayar</dt><dd class="tabular-nums">{{ Fungsi::angka($bagianLama['lebih']) }}</dd></div>@endif
                    </dl>
                </x-kartu>
            @endif
        </div>
    </div>
    @else
    @php $bolehUbah = auth()->user()->punyaPeran('Staf Operasional', 'Staf Akuntansi'); @endphp
    @if ($bolehUbah)<x-tombol :href="route('cicilan.tambah')" ikon="tambah" class="mb-6">Entry cicilan</x-tombol>@endif

    <x-kartu rapat judul="Daftar cicilan" :keterangan="Fungsi::tanggal($dari).' s.d. '.Fungsi::tanggal($sampai)">
        <x-slot:aksi>
            <form method="GET" class="flex flex-wrap items-end gap-2">
                <x-field name="dari" label="Dari" jenis="date" :value="$dari" />
                <x-field name="sampai" label="Sampai" jenis="date" :value="$sampai" />
                <x-field name="cari" label="Kontrak / nama" :value="$cari" class="w-44" />
                <x-tombol-filter />
                <x-tombol :href="request()->fullUrlWithQuery(['unduh' => 'excel'])" varian="sukses" ikon="unduh">Unduh Excel</x-tombol>
            </form>
        </x-slot:aksi>
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>Tanggal</th><th>No bukti</th><th>NK</th><th>Nama</th><th>Wilayah</th><th class="angka">Pokok</th><th class="angka">Jasa</th><th class="angka">Lebih</th><th class="angka">Jumlah</th><th>Dicatat</th>@if ($bolehUbah)<th class="text-right">Aksi</th>@endif</tr></thead>
                <tbody>
                    @forelse ($daftarCicilan as $c)
                        <tr>
                            <td class="whitespace-nowrap">{{ Fungsi::tanggal($c['jurnal']->tanggal) }}</td>
                            <td class="whitespace-nowrap font-mono text-xs">{{ $c['jurnal']->no_bukti }}</td>
                            <td><a href="{{ route('kartu-piutang', ['kontrak' => $c['jurnal']->no_kontrak]) }}" class="tautan">{{ $c['jurnal']->no_kontrak }}</a></td>
                            <td>{{ $c['jurnal']->kontrak?->nama_mitra }}</td>
                            <td class="text-xs">{{ $c['jurnal']->kontrak?->kabupaten }}</td>
                            <td class="angka">{{ Fungsi::angka($c['pokok']) }}</td>
                            <td class="angka">{{ Fungsi::angka($c['jasa']) }}</td>
                            <td class="angka">{{ $c['lebih'] ? Fungsi::angka($c['lebih']) : '–' }}</td>
                            <td class="angka font-semibold">{{ Fungsi::angka($c['jumlah']) }}</td>
                            <td class="text-xs text-slate-500">{{ $c['jurnal']->pembuat?->nama ?? '–' }}</td>
                            @if ($bolehUbah)
                                <td class="text-right"><x-tombol :href="route('cicilan.edit', $c['jurnal'])" varian="sekunder" kecil ikon="ubah" title="Ubah cicilan {{ $c['jurnal']->no_bukti }}">Edit</x-tombol></td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $bolehUbah ? 11 : 10 }}" class="py-10 text-center text-slate-500">Belum ada cicilan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
                @if ($daftarCicilan->isNotEmpty())
                    <tfoot class="bg-slate-50 font-semibold">
                        <tr><td colspan="5" class="px-3 py-2.5">Jumlah ({{ $daftarCicilan->count() }} transaksi)</td>
                            <td class="angka px-3">{{ Fungsi::angka($daftarCicilan->sum('pokok')) }}</td>
                            <td class="angka px-3">{{ Fungsi::angka($daftarCicilan->sum('jasa')) }}</td>
                            <td class="angka px-3">{{ Fungsi::angka($daftarCicilan->sum('lebih')) }}</td>
                            <td class="angka px-3">{{ Fungsi::angka($daftarCicilan->sum('jumlah')) }}</td><td></td>@if ($bolehUbah)<td></td>@endif</tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </x-kartu>

    @endif

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('entryCicilan', (alamat, kontrak, jumlah, tanggal, kecuali) => ({
                kontrak: kontrak ?? '', jumlah: jumlah ?? '', tanggal, info: null, manual: {{ old('manual') ? 'true' : 'false' }}, kirim: false,
                periksa() {
                    if (!this.kontrak) { this.info = null; return; }
                    const q = new URLSearchParams({ no_kontrak: this.kontrak, tanggal: this.tanggal, jumlah: this.jumlah || '0' });
                    if (kecuali) q.set('kecuali', kecuali); // saat mengubah, cicilan ini tidak ikut dihitung
                    fetch(alamat + '?' + q, { headers: { Accept: 'application/json' } })
                        .then((r) => (r.ok ? r.json() : null)).then((d) => { this.info = d; }).catch(() => { this.info = null; });
                },
            }));
        });
    </script>
</x-layouts.app>
