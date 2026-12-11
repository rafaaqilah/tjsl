@php use App\Support\Fungsi; @endphp
<x-layouts.app judul="Entry Cicilan" subjudul="Uang masuk dari Mitra Binaan langsung menjadi jurnal angsuran dan masuk kartu piutang">
    @if (($halaman ?? 'daftar') === 'form')
    <div class="mb-6"><x-tombol :href="route('cicilan')" varian="sekunder" ikon="kembali">Kembali ke daftar cicilan</x-tombol></div>
    <div class="max-w-4xl">
        <x-kartu judul="Entry cicilan" keterangan="Pembagian otomatis: jasa → pokok tertunggak → angsuran berikutnya → kelebihan bayar">
            <form method="POST" action="{{ route('cicilan.simpan') }}" data-judul="Simpan cicilan?" data-konfirmasi="Cicilan akan langsung dicatat sebagai jurnal angsuran dan masuk kartu piutang. Pastikan kontrak, tanggal, dan jumlah sudah benar."
                  x-data="entryCicilan('{{ route('cicilan.rincian') }}', {{ Js::from(old('no_kontrak', $pilihKontrak)) }}, {{ Js::from(old('jumlah')) }}, {{ Js::from(old('tanggal', now()->toDateString())) }})"
                  x-init="periksa()" x-on:submit="kirim = true" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                <div class="grid gap-4 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label for="f-kontrak" class="mb-1.5 block text-sm font-medium text-slate-700">Nomor kontrak <span class="text-inti-600">*</span></label>
                        <input id="f-kontrak" name="no_kontrak" list="daftar-kontrak" x-model="kontrak" x-on:change="periksa()" required autocomplete="off" placeholder="Ketik nomor kontrak atau nama"
                               class="block min-h-11 w-full rounded-xl border-0 px-3.5 text-sm shadow-sm ring-1 ring-inset {{ $errors->has('no_kontrak') ? 'ring-inti-500' : 'ring-slate-300' }} focus:ring-2 focus:ring-navy-600">
                        <datalist id="daftar-kontrak">
                            @foreach ($pilihanKontrak as $k)<option value="{{ $k->no_kontrak }}">{{ $k->nama_mitra }} · {{ $k->kabupaten }} · {{ Fungsi::rupiah($k->angsuran_bulanan) }}/bln</option>@endforeach
                        </datalist>
                    </div>
                    <x-field name="tanggal" label="Tanggal bayar" jenis="date" wajib x-model="tanggal" x-on:change="periksa()" :max="now()->toDateString()" />
                    <div>
                        <label for="f-jumlah" class="mb-1.5 block text-sm font-medium text-slate-700">Jumlah dibayar <span class="text-inti-600">*</span></label>
                        <input id="f-jumlah" name="jumlah" x-model="jumlah" x-on:input.debounce.400ms="periksa()" inputmode="decimal" required placeholder="0"
                               class="block min-h-11 w-full rounded-xl border-0 px-3.5 text-right text-lg font-semibold tabular-nums shadow-sm ring-1 ring-inset {{ $errors->has('jumlah') ? 'ring-inti-500' : 'ring-slate-300' }} focus:ring-2 focus:ring-navy-600">
                    </div>
                    <x-field name="referensi" label="No. referensi / mutasi bank" hint="Mencegah transaksi bank yang sama tercatat dua kali" class="md:col-span-2" />
                    <x-field name="keterangan" label="Keterangan" class="md:col-span-2" placeholder="Opsional" />
                </div>

                <div x-show="info" x-cloak class="rounded-2xl bg-slate-50 p-4 text-sm ring-1 ring-slate-200">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-semibold text-navy-800"><span x-text="info?.nama"></span> <span class="font-normal text-slate-500" x-text="'· ' + (info?.wilayah ?? '')"></span></p>
                        <span class="rounded-full bg-kertas px-2.5 py-1 text-xs font-semibold ring-1 ring-slate-200" x-text="info?.kolektibilitas + (info?.telat ? ' · telat ' + info.telat + ' hari' : '')"></span>
                    </div>
                    <p x-show="info && !info.disalurkan" class="mt-2 text-inti-700">Kontrak ini belum disalurkan, cicilan belum bisa dicatat.</p>
                    <dl class="mt-3 grid grid-cols-2 gap-x-6 gap-y-1 sm:grid-cols-4">
                        <div><dt class="text-xs text-slate-500">Angsuran/bln</dt><dd class="font-semibold tabular-nums" x-text="info?.angsuran_bulanan"></dd></div>
                        <div><dt class="text-xs text-slate-500">Saldo pokok</dt><dd class="font-semibold tabular-nums" x-text="info?.saldo_pokok"></dd></div>
                        <div><dt class="text-xs text-slate-500">Saldo jasa</dt><dd class="font-semibold tabular-nums" x-text="info?.saldo_jasa"></dd></div>
                        <div><dt class="text-xs text-slate-500">Tunggakan</dt><dd class="font-semibold tabular-nums text-inti-700" x-text="info?.tunggakan"></dd></div>
                    </dl>
                    <div x-show="info?.bagian" class="mt-3 grid grid-cols-3 gap-3 border-t border-slate-200 pt-3">
                        <div><p class="text-xs text-slate-500">Jasa</p><p class="text-base font-bold tabular-nums text-navy-800" x-text="info?.bagian?.jasa"></p></div>
                        <div><p class="text-xs text-slate-500">Pokok</p><p class="text-base font-bold tabular-nums text-navy-800" x-text="info?.bagian?.pokok"></p></div>
                        <div><p class="text-xs text-slate-500">Kelebihan bayar</p><p class="text-base font-bold tabular-nums text-navy-800" x-text="info?.bagian?.lebih"></p></div>
                    </div>
                </div>

                <label class="flex min-h-11 items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="manual" value="1" x-model="manual" @checked(old('manual')) class="h-5 w-5 rounded border-slate-300"> Atur pokok dan jasa sendiri
                </label>
                <div x-show="manual" x-cloak class="grid gap-4 md:grid-cols-2">
                    <x-field name="pokok" label="Pokok" jenis="uang" />
                    <x-field name="jasa" label="Jasa" jenis="uang" hint="Sisa dari jumlah dicatat sebagai kelebihan bayar" />
                </div>

                <div class="flex justify-end gap-3">
                    <x-tombol :href="route('cicilan')" varian="sekunder">Batal</x-tombol>
                    <x-tombol type="submit" ikon="centang" x-bind:disabled="kirim || (info && !info.disalurkan)">Simpan cicilan & buat jurnal</x-tombol>
                </div>
            </form>
        </x-kartu>
    </div>
    @else
    @if (auth()->user()->punyaPeran('Staf Operasional', 'Staf Akuntansi'))<x-tombol :href="route('cicilan.tambah')" ikon="tambah" class="mb-6">Entry cicilan</x-tombol>@endif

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
                <thead><tr><th>Tanggal</th><th>No bukti</th><th>NK</th><th>Nama</th><th>Wilayah</th><th class="angka">Pokok</th><th class="angka">Jasa</th><th class="angka">Lebih</th><th class="angka">Jumlah</th><th>Dicatat</th></tr></thead>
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
                        </tr>
                    @empty
                        <tr><td colspan="10" class="py-10 text-center text-slate-500">Belum ada cicilan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
                @if ($daftarCicilan->isNotEmpty())
                    <tfoot class="bg-slate-50 font-semibold">
                        <tr><td colspan="5" class="px-3 py-2.5">Jumlah ({{ $daftarCicilan->count() }} transaksi)</td>
                            <td class="angka px-3">{{ Fungsi::angka($daftarCicilan->sum('pokok')) }}</td>
                            <td class="angka px-3">{{ Fungsi::angka($daftarCicilan->sum('jasa')) }}</td>
                            <td class="angka px-3">{{ Fungsi::angka($daftarCicilan->sum('lebih')) }}</td>
                            <td class="angka px-3">{{ Fungsi::angka($daftarCicilan->sum('jumlah')) }}</td><td></td></tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </x-kartu>

    @endif

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('entryCicilan', (alamat, kontrak, jumlah, tanggal) => ({
                kontrak: kontrak ?? '', jumlah: jumlah ?? '', tanggal, info: null, manual: {{ old('manual') ? 'true' : 'false' }}, kirim: false,
                periksa() {
                    if (!this.kontrak) { this.info = null; return; }
                    const q = new URLSearchParams({ no_kontrak: this.kontrak, tanggal: this.tanggal, jumlah: this.jumlah || '0' });
                    fetch(alamat + '?' + q, { headers: { Accept: 'application/json' } })
                        .then((r) => (r.ok ? r.json() : null)).then((d) => { this.info = d; }).catch(() => { this.info = null; });
                },
            }));
        });
    </script>
</x-layouts.app>
