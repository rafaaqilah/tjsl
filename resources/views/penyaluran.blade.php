@php use App\Support\Fungsi; $boleh = auth()->user()->punyaPeran('Staf Operasional', 'Staf Akuntansi'); @endphp
<x-layouts.app judul="Penyaluran Dana" subjudul="Dicatat setelah dana ditransfer ke Mitra Binaan melalui BRI · setiap data otomatis dibuatkan jurnal penyaluran">
    @if (($halaman ?? 'daftar') === 'form')
        <div class="mb-6"><x-tombol :href="route('penyaluran')" varian="sekunder" ikon="kembali">Kembali ke data penyaluran</x-tombol></div>
        <x-kartu judul="Entry penyaluran" class="mb-6">
            @if ($belumDisalurkan->isEmpty())
                <p class="text-sm text-slate-500">Semua kontrak aktif sudah tercatat penyalurannya. Kontrak baru dibuat di menu <a href="{{ route('kontrak') }}" class="tautan">Kontrak</a>.</p>
            @else
                <form method="POST" action="{{ route('penyaluran.simpan') }}" enctype="multipart/form-data" data-judul="Simpan penyaluran?" data-konfirmasi="Penyaluran akan langsung dijurnal (Piutang Mitra Binaan / Bank). Satu kontrak hanya bisa disalurkan sekali." class="grid gap-4 md:grid-cols-2 xl:grid-cols-4"
                      x-data="{ kirim: false, kontrak: {{ Js::from(old('no_kontrak', $pilihKontrak)) }}, data: {{ Js::from($belumDisalurkan->mapWithKeys(fn ($k) => [$k->no_kontrak => ['nama' => $k->nama_mitra, 'pinjaman' => Fungsi::rupiah($k->pinjaman)]])) }} }"
                      x-on:submit="kirim = true">
                    @csrf
                    <x-field name="no_kontrak" label="Kontrak" jenis="select" wajib x-model="kontrak" class="md:col-span-2" data-cari="Cari nomor kontrak, nama, wilayah…"
                        :opsi="$belumDisalurkan->mapWithKeys(fn ($k) => [$k->no_kontrak => $k->no_kontrak.' · '.$k->nama_mitra.' · '.$k->kabupaten.' · '.Fungsi::rupiah($k->pinjaman)])->all()"
                        :data-opsi="$belumDisalurkan->mapWithKeys(fn ($k) => [$k->no_kontrak => ['data-tanggal' => $k->tanggal_kontrak->toDateString()]])->all()" :value="$pilihKontrak" />
                    <div class="rounded-xl bg-slate-50 p-3 text-sm md:col-span-2">
                        <p class="text-slate-500">Jumlah disalurkan (sesuai kontrak)</p>
                        <p class="text-lg font-bold tabular-nums text-navy-800" x-text="data[kontrak]?.pinjaman ?? '–'"></p>
                    </div>
                    <x-field name="tanggal" label="Tanggal transfer" jenis="date" wajib :value="now()->toDateString()" :max="now()->toDateString()" data-min-dari="#f-no_kontrak" hint="Antara tanggal kontrak dan hari ini" />
                    <div>
                        <span class="mb-1.5 block text-sm font-medium text-slate-700">Dari rekening</span>
                        <p class="flex min-h-11 items-center rounded-xl bg-slate-50 px-3.5 text-sm font-semibold text-navy-800 ring-1 ring-inset ring-slate-200">{{ config('tjsl.rekening_penerimaan')[config('tjsl.bank_utama')] ?? 'Bank BRI' }}</p>
                    </div>
                    <div>
                        <span class="mb-1.5 block text-sm font-medium text-slate-700">Bank tujuan</span>
                        <p class="flex min-h-11 items-center rounded-xl bg-slate-50 px-3.5 text-sm font-semibold text-navy-800 ring-1 ring-inset ring-slate-200">BRI</p>
                    </div>
                    <x-field name="no_rekening_tujuan" label="No. rekening Mitra Binaan" />
                    <x-field name="atas_nama" label="Atas nama rekening" x-bind:placeholder="data[kontrak]?.nama ?? ''" />
                    <x-field name="no_referensi" label="No. referensi transfer" />
                    <div class="md:col-span-2" x-data="{ pratinjau: null, nama: '' }">
                        <label for="f-bukti" class="mb-1.5 block text-sm font-medium text-slate-700">Bukti transfer <span class="text-slate-400" style="font-weight: 400">(opsional)</span></label>
                        <input id="f-bukti" name="bukti" type="file" accept="image/png,image/jpeg"
                               x-on:change="const f = $event.target.files[0]; nama = f ? f.name + ' · ' + (f.size / 1048576).toFixed(2) + ' MB' : ''; pratinjau = f ? URL.createObjectURL(f) : null"
                               @if ($errors->has('bukti')) aria-invalid="true" @endif
                               class="block min-h-11 w-full rounded-xl border-0 bg-isian px-3.5 py-2 text-sm text-slate-700 shadow-sm ring-1 ring-inset ring-slate-300 file:mr-3 file:rounded-lg file:border-0 file:bg-navy-50 file:px-3 file:py-1.5 file:text-navy-700">
                        @error('bukti')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                        <p class="hint-isian mt-1.5 text-xs text-slate-500">Gambar PNG atau JPG, maksimal 2 MB.</p>
                        <template x-if="pratinjau">
                            <div class="mt-3 flex items-center gap-3 rounded-xl bg-slate-50 ring-1 ring-inset ring-slate-200" style="padding: 8px">
                                <img :src="pratinjau" alt="Pratinjau bukti transfer" class="rounded-lg" style="height: 80px; width: 80px; object-fit: cover">
                                <span class="text-xs text-slate-600" x-text="nama"></span>
                            </div>
                        </template>
                    </div>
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
        </div>
    @endif

    <x-kartu rapat :judul="'Data penyaluran '.$tahun">
        <form method="GET" class="rp-filter border-b border-slate-100 px-6 py-4">
            <x-field name="tahun" label="Tahun" jenis="number" :value="$tahun" class="w-28" />
            <x-field name="cari" label="Kontrak / nama" :value="$cari" class="w-56" />
            <x-tombol-filter />
            <x-tombol :href="request()->fullUrlWithQuery(['unduh' => 'excel'])" varian="sukses" ikon="unduh" class="ml-auto">Unduh Excel</x-tombol>
        </form>
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>Tanggal</th><th>NK</th><th>Mitra</th><th>Wilayah</th><th class="angka">Jumlah</th><th class="aksi">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($daftar as $d)
                        <tr>
                            <td class="whitespace-nowrap">{{ Fungsi::tanggal($d->tanggal) }}</td>
                            <td class="font-semibold"><a class="tautan" href="{{ route('penyaluran.lihat', $d) }}">{{ $d->no_kontrak }}</a></td>
                            <td style="min-width: 160px"><a href="{{ route('penyaluran.lihat', $d) }}" class="rp-utama hover:underline">{{ $d->kontrak->nama_mitra }}</a><p class="rp-sub">{{ $d->kontrak->sektor }}</p></td>
                            <td>{{ $d->kontrak->kabupaten }}<p class="rp-sub">{{ $d->kontrak->provinsi }}</p></td>
                            <td class="angka font-semibold">{{ Fungsi::angka($d->jumlah) }}</td>
                            <td class="aksi"><a href="{{ route('penyaluran.lihat', $d) }}" class="tautan text-xs">Lihat</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada penyaluran pada tahun ini.</td></tr>
                    @endforelse
                </tbody>
                @if ($daftar->isNotEmpty())
                    <tfoot class="bg-slate-50 font-semibold"><tr><td colspan="4" class="px-3 py-2.5">Jumlah {{ $daftar->count() }} Mitra Binaan</td><td class="angka px-3">{{ Fungsi::angka($daftar->sum(fn ($d) => Fungsi::sen($d->jumlah))) }}</td><td></td></tr></tfoot>
                @endif
            </table>
        </div>
    </x-kartu>
    @endif
</x-layouts.app>
