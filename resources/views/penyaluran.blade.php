@php use App\Support\Fungsi; $boleh = auth()->user()->punyaPeran('Staf Operasional', 'Staf Akuntansi'); @endphp
<x-layouts.app judul="Penyaluran Dana" subjudul="Data penyaluran pinjaman ke Mitra Binaan melalui BRI · setiap data otomatis dibuatkan jurnal penyaluran">
    @if (($halaman ?? 'daftar') === 'form')
        <div class="mb-6"><x-tombol :href="route('penyaluran')" varian="sekunder" ikon="kembali">Kembali ke data penyaluran</x-tombol></div>
        <x-kartu judul="Entry penyaluran" keterangan="Jurnal yang dibuat: Dr Piutang Pinjaman Mitra Binaan · Cr Bank (rekening sumber)" class="mb-6">
            @if ($belumDisalurkan->isEmpty())
                <p class="text-sm text-slate-500">Semua kontrak aktif sudah disalurkan. Tambah Mitra Binaan/kontrak baru di menu Mitra Binaan.</p>
            @else
                <form method="POST" action="{{ route('penyaluran.simpan') }}" data-judul="Simpan penyaluran?" data-konfirmasi="Penyaluran akan langsung dijurnal (Piutang Mitra Binaan / Bank). Satu kontrak hanya bisa disalurkan sekali." class="grid gap-4 md:grid-cols-2 xl:grid-cols-4"
                      x-data="{ kirim: false, kontrak: {{ Js::from(old('no_kontrak', $pilihKontrak)) }}, data: {{ Js::from($belumDisalurkan->mapWithKeys(fn ($k) => [$k->no_kontrak => ['nama' => $k->nama_mitra, 'pinjaman' => Fungsi::rupiah($k->pinjaman)]])) }} }"
                      x-on:submit="kirim = true">
                    @csrf
                    <x-field name="no_kontrak" label="Kontrak" jenis="select" wajib x-model="kontrak" class="md:col-span-2"
                        :opsi="$belumDisalurkan->mapWithKeys(fn ($k) => [$k->no_kontrak => $k->no_kontrak.' · '.$k->nama_mitra.' · '.$k->kabupaten])->all()" :value="$pilihKontrak" />
                    <div class="rounded-xl bg-slate-50 p-3 text-sm md:col-span-2">
                        <p class="text-slate-500">Jumlah disalurkan (sesuai kontrak)</p>
                        <p class="text-lg font-bold tabular-nums text-navy-800" x-text="data[kontrak]?.pinjaman ?? '–'"></p>
                    </div>
                    <x-field name="tanggal" label="Tanggal transfer" jenis="date" wajib :value="now()->toDateString()" :max="now()->toDateString()" />
                    <x-field name="rekening_sumber" label="Dari rekening" jenis="select" wajib :kosong="false" :value="config('tjsl.bank_utama')" :opsi="config('tjsl.rekening_penerimaan')" />
                    <x-field name="bank_tujuan" label="Bank tujuan" jenis="select" wajib :kosong="false" value="BRI" :opsi="array_combine(config('tjsl.bank_pengirim'), config('tjsl.bank_pengirim'))" />
                    <x-field name="no_rekening_tujuan" label="No. rekening Mitra Binaan" />
                    <x-field name="atas_nama" label="Atas nama rekening" x-bind:placeholder="data[kontrak]?.nama ?? ''" />
                    <x-field name="no_referensi" label="No. referensi / bukti transfer" />
                    <x-field name="keterangan" label="Keterangan" class="md:col-span-2" />
                    <div class="flex items-end justify-end gap-3 md:col-span-2 xl:col-span-4">
                        <x-tombol :href="route('penyaluran')" varian="sekunder">Batal</x-tombol>
                        <x-tombol type="submit" ikon="kirim" x-bind:disabled="kirim">Simpan penyaluran & buat jurnal</x-tombol>
                    </div>
                </form>
            @endif
        </x-kartu>
    @else
    @if ($boleh)
        <div class="mb-6 flex flex-wrap items-center gap-3">
            <x-tombol :href="route('penyaluran.tambah')" ikon="tambah">Entry penyaluran</x-tombol>
            @if ($belumDisalurkan->isNotEmpty())<span class="text-sm text-slate-500">{{ $belumDisalurkan->count() }} kontrak aktif belum disalurkan</span>@endif
        </div>
    @endif

    <x-kartu rapat :judul="'Data penyaluran '.$tahun">
        <x-slot:aksi>
            <form method="GET" class="flex flex-wrap items-end gap-2">
                <x-field name="tahun" label="Tahun" jenis="number" :value="$tahun" class="w-28" />
                <x-field name="cari" label="Kontrak / nama" :value="$cari" class="w-44" />
                <x-tombol-filter />
                <x-tombol :href="request()->fullUrlWithQuery(['unduh' => 'excel'])" varian="sukses" ikon="unduh">Unduh Excel</x-tombol>
            </form>
        </x-slot:aksi>
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>Tanggal</th><th>NK</th><th>Mitra</th><th>Wilayah</th><th>Dari rekening</th><th>Tujuan</th><th>Referensi</th><th class="angka">Jumlah</th><th>Jurnal</th></tr></thead>
                <tbody>
                    @forelse ($daftar as $d)
                        <tr>
                            <td class="whitespace-nowrap">{{ Fungsi::tanggal($d->tanggal) }}</td>
                            <td class="font-semibold"><a class="tautan" href="{{ route('kartu-piutang', ['kontrak' => $d->no_kontrak]) }}">{{ $d->no_kontrak }}</a></td>
                            <td>{{ $d->kontrak->nama_mitra }}<p class="text-xs text-slate-500">{{ $d->kontrak->sektor }}</p></td>
                            <td>{{ $d->kontrak->kabupaten }}<p class="text-xs text-slate-500">{{ $d->kontrak->provinsi }}</p></td>
                            <td class="text-xs">{{ $d->rekening?->nama }}</td>
                            <td class="text-xs">{{ $d->bank_tujuan }} {{ $d->no_rekening_tujuan }}<br>{{ $d->atas_nama }}</td>
                            <td class="font-mono text-xs">{{ $d->no_referensi ?? '–' }}</td>
                            <td class="angka font-semibold">{{ Fungsi::angka($d->jumlah) }}</td>
                            <td>@if ($d->jurnal)<a class="tautan font-mono text-xs" href="{{ route('jurnal', ['lihat' => $d->id_jurnal, 'dari' => $d->tanggal->toDateString(), 'sampai' => $d->tanggal->toDateString()]) }}">{{ $d->jurnal->no_bukti }}</a>@else<x-status nilai="Menunggu">Belum dijurnal</x-status>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="py-8 text-center text-slate-500">Belum ada penyaluran pada tahun ini.</td></tr>
                    @endforelse
                </tbody>
                @if ($daftar->isNotEmpty())
                    <tfoot class="bg-slate-50 font-semibold"><tr><td colspan="7" class="px-3 py-2.5">Jumlah {{ $daftar->count() }} Mitra Binaan</td><td class="angka px-3">{{ Fungsi::angka($daftar->sum(fn ($d) => Fungsi::sen($d->jumlah))) }}</td><td></td></tr></tfoot>
                @endif
            </table>
        </div>
    </x-kartu>
    @endif
</x-layouts.app>
