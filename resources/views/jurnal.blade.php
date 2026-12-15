@php
    use App\Support\Fungsi;
    use App\Models\Jurnal;
    $akt = auth()->user()->punyaPeran('Staf Akuntansi', 'Staf Operasional');
    $barisAwal = old('baris', [['kode_akun' => '', 'debet' => '', 'kredit' => ''], ['kode_akun' => '', 'debet' => '', 'kredit' => '']]);
    $contoh = [
        'Angsuran' => 'Cicilan: Dr Bank BRI · Cr Piutang MB, Cr Jasa Adm. Pinjaman (wajib nomor kontrak)',
        'Penyaluran' => 'Penyaluran: Dr Piutang MB · Cr Bank BRI (wajib nomor kontrak)',
        'Piutang' => 'Reklasifikasi/hapus buku: Dr Piutang Bermasalah · Cr Piutang MB',
        'Penyisihan' => 'Penyisihan: Dr Beban Penyisihan Piutang · Cr Alokasi Penyisihan Piutang',
        'Pendapatan' => 'Pendapatan: Dr Bank · Cr Pendapatan Bunga/Jasa Giro/Lain-lain',
        'Beban' => 'Beban: Dr Beban Adm. & Umum · Cr Bank/Kas',
        'Saldo Awal' => 'Saldo awal akun atau saldo awal piutang kontrak lama',
        'Umum' => 'Jurnal penyesuaian lainnya',
    ];
@endphp
<x-layouts.app judul="Jurnal Umum" subjudul="Jurnal angsuran, penyaluran, piutang, beban dan pendapatan · dibuat otomatis (cicilan, penyaluran) atau dibuat sendiri">
    <div>
        @if (($halaman ?? 'daftar') === 'daftar' && $akt)
            <div class="mb-6 flex flex-wrap items-center gap-3">
                <x-tombol :href="route('jurnal.tambah')" ikon="tambah">Input jurnal</x-tombol>
                <p class="text-xs text-slate-500">Cicilan dan penyaluran langsung dijurnal otomatis oleh sistem.</p>
            </div>
        @endif
        @if (($halaman ?? 'daftar') === 'form' && $akt)
            <div class="mb-6"><x-tombol :href="route('jurnal')" varian="sekunder" ikon="kembali">Kembali ke daftar jurnal</x-tombol></div>
            <x-kartu judul="Input jurnal sendiri" keterangan="Untuk jurnal piutang, penyisihan, beban, pendapatan, saldo awal, atau koreksi. Jurnal dengan nomor kontrak langsung masuk kartu piutang mitra tersebut." class="mb-6">
                <form method="POST" action="{{ route('jurnal.simpan') }}" data-judul="Simpan jurnal?" data-konfirmasi="Pastikan akun, debet, dan kredit sudah benar. Jurnal dengan nomor kontrak langsung masuk kartu piutang."
                      x-data="{ kirim: false, jenis: {{ Js::from(old('jenis', 'Umum')) }}, contoh: {{ Js::from($contoh) }}, baris: {{ Js::from(array_values($barisAwal)) }},
                                get debet() { return this.baris.reduce((t, b) => t + keAngka(b.debet), 0) },
                                get kredit() { return this.baris.reduce((t, b) => t + keAngka(b.kredit), 0) },
                                get seimbang() { return this.debet > 0 && Math.abs(this.debet - this.kredit) < 0.005 } }"
                      x-on:submit="kirim = true">
                    @csrf
                    <input type="hidden" name="token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                        <x-field name="tanggal" label="Tanggal" jenis="date" wajib :value="now()->toDateString()" />
                        <x-field name="jenis" label="Jenis jurnal" jenis="select" wajib :kosong="false" x-model="jenis" :opsi="array_combine(Jurnal::JENIS, Jurnal::JENIS)" />
                        <x-field name="no_kontrak" label="Nomor kontrak" jenis="select" kosong="— Tanpa kontrak —" :opsi="$pilihanKontrak->mapWithKeys(fn ($k) => [$k->no_kontrak => $k->no_kontrak.' · '.$k->nama_mitra])->all()" />
                        <x-field name="keterangan" label="Keterangan" wajib />
                    </div>
                    <p class="mt-3 rounded-xl bg-navy-50 px-4 py-2 text-xs text-navy-700" x-text="contoh[jenis]"></p>

                    <div class="mt-4 overflow-x-auto">
                        <table class="tabel">
                            <thead><tr><th class="w-1/2">Akun</th><th class="angka">Debet</th><th class="angka">Kredit</th><th></th></tr></thead>
                            <tbody>
                                <template x-for="(b, i) in baris" :key="i">
                                    <tr>
                                        <td><select :name="`baris[${i}][kode_akun]`" x-model="b.kode_akun" class="min-h-11 w-full rounded-lg border-0 px-2 text-sm ring-1 ring-slate-300">
                                            <option value="">— Pilih akun —</option>
                                            @foreach ($pilihanAkun as $kode => $nama)<option value="{{ $kode }}">{{ $nama }}</option>@endforeach
                                        </select></td>
                                        <td><input :name="`baris[${i}][debet]`" x-model="b.debet" x-on:input="if (keAngka(b.debet) > 0) b.kredit = ''" inputmode="decimal" class="min-h-11 w-40 rounded-lg border-0 px-2 text-right text-sm tabular-nums ring-1 ring-slate-300"></td>
                                        <td><input :name="`baris[${i}][kredit]`" x-model="b.kredit" x-on:input="if (keAngka(b.kredit) > 0) b.debet = ''" inputmode="decimal" class="min-h-11 w-40 rounded-lg border-0 px-2 text-right text-sm tabular-nums ring-1 ring-slate-300"></td>
                                        <td><button type="button" x-show="baris.length > 2" x-on:click="baris.splice(i, 1)" class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-slate-400 hover:bg-inti-50 hover:text-inti-600" aria-label="Hapus baris"><x-ikon nama="tutup" /></button></td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot class="bg-slate-50 font-semibold">
                                <tr>
                                    <td class="px-3 py-2.5"><button type="button" class="tautan text-sm" x-on:click="baris.push({ kode_akun: '', debet: '', kredit: '' })">+ Tambah baris</button></td>
                                    <td class="angka px-3" x-text="rupiah(debet)"></td>
                                    <td class="angka px-3" x-text="rupiah(kredit)"></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    @error('baris')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                    <div class="mt-4 flex flex-wrap items-center justify-end gap-3">
                        <span x-show="!seimbang" class="text-sm text-inti-700">Debet dan kredit belum seimbang</span>
                        <span x-show="seimbang" x-cloak class="text-sm text-emerald-700">Seimbang</span>
                        <x-tombol :href="route('jurnal')" varian="sekunder">Batal</x-tombol>
                        <x-tombol type="submit" ikon="centang" x-bind:disabled="kirim || !seimbang">Simpan jurnal</x-tombol>
                    </div>
                </form>
            </x-kartu>
        @else

        @if ($lihat)
            <x-kartu :judul="'Jurnal '.$lihat->no_bukti" :keterangan="Fungsi::tanggal($lihat->tanggal, 'd F Y').' · '.$lihat->jenis.($lihat->no_kontrak ? ' · kontrak '.$lihat->no_kontrak.' '.$lihat->kontrak?->nama_mitra : '').' · '.($lihat->otomatis ? 'otomatis' : 'manual').' · '.($lihat->pembuat?->nama ?? '-')" class="mb-6" rapat>
                <x-slot:aksi><x-tombol type="button" varian="sekunder" kecil ikon="cetak" x-on:click="window.print()">Cetak bukti</x-tombol></x-slot:aksi>
                <p class="px-6 pt-4 text-sm text-slate-600">{{ $lihat->keterangan }}</p>
                <table class="tabel mt-2">
                    <thead><tr><th>Akun</th><th class="angka">Debet</th><th class="angka">Kredit</th></tr></thead>
                    <tbody>
                        @foreach ($lihat->detail as $d)
                            <tr><td><span class="font-mono text-xs">{{ $d->kode_akun }}</span> {{ $d->akun->nama }}</td><td class="angka">{{ Fungsi::sen($d->debet) ? Fungsi::angka($d->debet) : '' }}</td><td class="angka">{{ Fungsi::sen($d->kredit) ? Fungsi::angka($d->kredit) : '' }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </x-kartu>
        @endif

        <div class="mb-4 flex flex-wrap gap-2 print:hidden">
            @php $tabAktif = $filter['kelompok'] ?? null; @endphp
            <a href="{{ route('jurnal', array_filter(['dari' => $dari, 'sampai' => $sampai])) }}" @class(['inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-semibold ring-1', 'bg-navy-800 text-white ring-navy-800' => ! $tabAktif, 'bg-kertas text-navy-800 ring-slate-300 hover:bg-slate-50' => $tabAktif])>Semua jurnal</a>
            @foreach (\App\Http\Controllers\JurnalController::KELOMPOK as $kunci => [$judulTab])
                <a href="{{ route('jurnal', ['kelompok' => $kunci, 'dari' => $dari, 'sampai' => $sampai]) }}" @class(['inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-semibold ring-1', 'bg-navy-800 text-white ring-navy-800' => $tabAktif === $kunci, 'bg-kertas text-navy-800 ring-slate-300 hover:bg-slate-50' => $tabAktif !== $kunci])>{{ $judulTab }}</a>
            @endforeach
        </div>

        <x-kartu rapat>
            <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-slate-100 px-6 py-4 print:hidden">
                @if ($tabAktif)<input type="hidden" name="kelompok" value="{{ $tabAktif }}">@endif
                <x-field name="dari" label="Dari" jenis="date" :value="$dari" />
                <x-field name="sampai" label="Sampai" jenis="date" :value="$sampai" />
                <x-field name="jenis" label="Jenis" jenis="select" kosong="Semua" :value="$filter['jenis'] ?? null" :opsi="array_combine(Jurnal::JENIS, Jurnal::JENIS)" class="w-40" />
                <x-field name="sumber" label="Dibuat" jenis="select" kosong="Semua" :value="$filter['sumber'] ?? null" :opsi="['otomatis' => 'Otomatis', 'manual' => 'Manual']" class="w-36" />
                <x-field name="cari" label="No bukti / kontrak / ket." :value="$filter['cari'] ?? null" class="w-56" />
                <x-tombol-filter />
                <x-tombol type="button" varian="sekunder" ikon="cetak" x-on:click="window.print()">Cetak</x-tombol>
                <x-tombol :href="request()->fullUrlWithQuery(['unduh' => 'excel'])" varian="sukses" ikon="unduh">Unduh Excel</x-tombol>
            </form>
            <x-laporan.kop :judul="$tabAktif ? \App\Http\Controllers\JurnalController::KELOMPOK[$tabAktif][0] : 'Jurnal Umum'" :periode="'Periode '.Fungsi::tanggal($dari, 'd F Y').' s.d. '.Fungsi::tanggal($sampai, 'd F Y')" class="mb-4" />
            <div class="overflow-x-auto">
                <table class="tabel">
                    <thead><tr><th>Tanggal</th><th>No bukti</th><th>Jenis</th><th>Kontrak</th><th>Keterangan</th><th>Akun</th><th class="angka">Debet</th><th class="angka">Kredit</th></tr></thead>
                    @forelse ($daftarJurnal as $j)
                        <tbody class="border-t-2 border-slate-200">
                            @foreach ($j->detail as $i => $d)
                                <tr>
                                    @if ($i === 0)
                                        <td rowspan="{{ $j->detail->count() }}" class="whitespace-nowrap">{{ Fungsi::tanggal($j->tanggal) }}</td>
                                        <td rowspan="{{ $j->detail->count() }}" class="whitespace-nowrap"><a href="{{ request()->fullUrlWithQuery(['lihat' => $j->id]) }}" class="tautan font-mono text-xs">{{ $j->no_bukti }}</a></td>
                                        <td rowspan="{{ $j->detail->count() }}"><x-status :nilai="$j->jenis" />@if ($j->otomatis)<p class="mt-1 text-[11px] text-slate-400">otomatis</p>@endif</td>
                                        <td rowspan="{{ $j->detail->count() }}">@if ($j->no_kontrak)<a class="tautan" href="{{ route('kartu-piutang', ['kontrak' => $j->no_kontrak]) }}">{{ $j->no_kontrak }}</a>@else–@endif</td>
                                        <td rowspan="{{ $j->detail->count() }}" class="max-w-64 text-xs text-slate-600">{{ $j->keterangan }}</td>
                                    @endif
                                    <td @class(['pl-8' => Fungsi::sen($d->kredit) > 0])><span class="font-mono text-xs text-slate-400">{{ $d->kode_akun }}</span> {{ $d->akun->nama }}</td>
                                    <td class="angka">{{ Fungsi::sen($d->debet) ? Fungsi::angka($d->debet) : '' }}</td>
                                    <td class="angka">{{ Fungsi::sen($d->kredit) ? Fungsi::angka($d->kredit) : '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    @empty
                        <tbody><tr><td colspan="8" class="py-10 text-center text-slate-500">Belum ada jurnal pada filter ini.</td></tr></tbody>
                    @endforelse
                </table>
            </div>
            <div class="px-6 py-4">{{ $daftarJurnal->links() }}</div>
        </x-kartu>
        @endif
    </div>
</x-layouts.app>
