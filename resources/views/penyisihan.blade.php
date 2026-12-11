@php
    use App\Support\Fungsi;
    $boleh = auth()->user()->punyaPeran('Staf Operasional', 'Staf Akuntansi');
    $kategori = array_keys(config('tjsl.kolektibilitas'));
    $totalSaldo = collect($aging['matriks'])->sum(fn ($baris) => array_sum($baris));
@endphp
<x-layouts.app judul="Penyisihan Piutang" subjudul="Kertas kerja aging → dihitung di Excel → hasil per sektor diinput → selisih dijurnal otomatis">
    @if ($halaman === 'form' && $boleh)
        <div class="mb-6"><x-tombol :href="route('penyisihan')" varian="sekunder" ikon="kembali">Kembali ke penyisihan piutang</x-tombol></div>
        <x-kartu judul="Input hasil penyisihan" keterangan="Isi angka kolom Penyisihan seharusnya dari kertas kerja Excel untuk setiap sektor.">
            <form method="POST" action="{{ route('penyisihan.simpan') }}" class="space-y-5"
                  data-judul="Simpan hasil penyisihan?" data-konfirmasi="Selisih dengan saldo Alokasi Penyisihan saat ini akan dijurnal otomatis (Beban Penyisihan Piutang / Alokasi Penyisihan)."
                  x-data="{ nilai: {{ Js::from(collect(config('tjsl.sektor'))->mapWithKeys(fn ($s) => [$s => old('nilai.'.$s, isset($perSektor[$s]) ? Fungsi::angka($perSektor[$s]) : '')])) }}, saldo: {{ Fungsi::rp($saldoAkun) }},
                            get total() { return Object.values(this.nilai).reduce((t, v) => t + keAngka(v), 0) } }">
                @csrf
                <x-field name="tanggal" label="Posisi per tanggal" jenis="date" wajib :value="$tanggal" :max="now()->toDateString()" class="max-w-xs" />
                <div class="overflow-x-auto">
                    <table class="tabel">
                        <thead><tr><th>Sektor</th><th class="angka">Saldo pokok piutang</th><th class="angka">Penyisihan saat ini</th><th class="angka">Penyisihan seharusnya</th></tr></thead>
                        <tbody>
                            @foreach (config('tjsl.sektor') as $sektor)
                                <tr>
                                    <td>Sektor {{ $sektor }}</td>
                                    <td class="angka">{{ Fungsi::angka(array_sum($aging['matriks'][$sektor] ?? [])) }}</td>
                                    <td class="angka">{{ Fungsi::angka($perSektor[$sektor] ?? 0) }}</td>
                                    <td class="angka"><input name="nilai[{{ $sektor }}]" x-model="nilai['{{ $sektor }}']" inputmode="decimal" placeholder="0" class="min-h-10 w-44 rounded-lg border-0 px-2 text-right text-sm tabular-nums ring-1 ring-slate-300"></td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-slate-50 font-semibold">
                            <tr><td class="px-3 py-2.5">Jumlah</td><td class="angka px-3">{{ Fungsi::angka($totalSaldo) }}</td><td class="angka px-3">{{ Fungsi::angka(array_sum($perSektor)) }}</td><td class="angka px-3" x-text="rupiah(total)"></td></tr>
                        </tfoot>
                    </table>
                </div>
                <div class="rounded-2xl bg-slate-50 p-4 text-sm">
                    <p>Saldo akun Alokasi Penyisihan saat ini: <strong>{{ Fungsi::rupiah($saldoAkun) }}</strong></p>
                    <p>Jurnal penyesuaian yang akan dibuat: <strong x-text="rupiah(Math.abs(total - saldo))"></strong>
                        <span x-show="total > saldo">(Dr Beban Penyisihan Piutang · Cr Alokasi Penyisihan)</span>
                        <span x-show="total < saldo" x-cloak>(Dr Alokasi Penyisihan · Cr Beban Penyisihan Piutang)</span>
                        <span x-show="total === saldo" x-cloak>(tidak ada jurnal)</span></p>
                </div>
                <div class="flex justify-end gap-3"><x-tombol :href="route('penyisihan')" varian="sekunder">Batal</x-tombol><x-tombol type="submit" ikon="centang">Simpan & buat jurnal</x-tombol></div>
            </form>
        </x-kartu>
    @else
        <div class="mb-6 flex flex-wrap items-end gap-3">
            <form method="GET" class="flex items-end gap-2"><x-field name="tanggal" label="Posisi per" jenis="date" :value="$tanggal" /><x-tombol type="submit" varian="sekunder" ikon="cari">Tampilkan</x-tombol></form>
            <x-tombol :href="route('penyisihan.kertas-kerja', ['tanggal' => $tanggal])" varian="sukses" ikon="unduh">Unduh kertas kerja aging (Excel)</x-tombol>
            @if ($boleh)<x-tombol :href="route('penyisihan.tambah', ['tanggal' => $tanggal])" ikon="tambah">Input hasil penyisihan</x-tombol>@endif
        </div>

        <div class="mb-6 grid gap-4 sm:grid-cols-3">
            <div class="rounded-3xl bg-kertas p-5 ring-1 ring-slate-200/70"><p class="text-sm text-slate-500">Saldo piutang pokok berjalan</p><p class="mt-1 text-2xl font-bold tabular-nums text-navy-800">{{ Fungsi::rupiah($totalSaldo) }}</p></div>
            <div class="rounded-3xl bg-kertas p-5 ring-1 ring-slate-200/70"><p class="text-sm text-slate-500">Saldo Alokasi Penyisihan (akun)</p><p class="mt-1 text-2xl font-bold tabular-nums text-navy-800">{{ Fungsi::rupiah($saldoAkun) }}</p></div>
            <div class="rounded-3xl bg-kertas p-5 ring-1 ring-slate-200/70"><p class="text-sm text-slate-500">Nilai bersih piutang</p><p class="mt-1 text-2xl font-bold tabular-nums text-navy-800">{{ Fungsi::rupiah($totalSaldo - $saldoAkun) }}</p></div>
        </div>

        <x-kartu judul="Umur piutang (aging) per sektor" :keterangan="'Saldo pokok per kategori kolektibilitas · posisi '.Fungsi::tanggal($tanggal, 'd F Y')" rapat class="mb-6">
            <div class="overflow-x-auto">
                <table class="tabel">
                    <thead><tr><th>Sektor</th>@foreach ($kategori as $k)<th class="angka">{{ $k }}</th>@endforeach<th class="angka">Jumlah</th><th class="angka">Penyisihan tercatat</th></tr></thead>
                    <tbody>
                        @forelse ($aging['sektor'] as $sektor)
                            <tr><td>Sektor {{ $sektor }}</td>@foreach ($kategori as $k)<td class="angka">{{ Fungsi::angka($aging['matriks'][$sektor][$k] ?? 0) }}</td>@endforeach
                                <td class="angka font-semibold">{{ Fungsi::angka(array_sum($aging['matriks'][$sektor])) }}</td><td class="angka">{{ Fungsi::angka($perSektor[$sektor] ?? 0) }}</td></tr>
                        @empty
                            <tr><td colspan="{{ count($kategori) + 3 }}" class="py-8 text-center text-slate-500">Tidak ada piutang berjalan.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-50 font-semibold"><tr><td class="px-3 py-2.5">Jumlah</td>
                        @foreach ($kategori as $k)<td class="angka px-3">{{ Fungsi::angka(collect($aging['matriks'])->sum(fn ($b) => $b[$k] ?? 0)) }}</td>@endforeach
                        <td class="angka px-3">{{ Fungsi::angka($totalSaldo) }}</td><td class="angka px-3">{{ Fungsi::angka(array_sum($perSektor)) }}</td></tr></tfoot>
                </table>
            </div>
        </x-kartu>

        <x-kartu judul="Riwayat hasil penyisihan" rapat>
            <table class="tabel">
                <thead><tr><th>Posisi</th><th>Rincian per sektor</th><th class="angka">Jumlah</th><th>Jurnal</th></tr></thead>
                <tbody>
                    @forelse ($riwayat as $tgl => $daftar)
                        <tr>
                            <td class="whitespace-nowrap">{{ Fungsi::tanggal($tgl) }}</td>
                            <td class="text-xs">{{ $daftar->map(fn ($p) => $p->sektor.' '.Fungsi::angka($p->nilai))->join(' · ') }}</td>
                            <td class="angka font-semibold">{{ Fungsi::angka($daftar->sum(fn ($p) => Fungsi::sen($p->nilai))) }}</td>
                            <td>@if ($daftar->first()->jurnal)<span class="font-mono text-xs">{{ $daftar->first()->jurnal->no_bukti }}</span>@else<span class="text-xs text-slate-400">tanpa selisih</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-8 text-center text-slate-500">Belum ada hasil kertas kerja yang diinput.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-kartu>
    @endif
</x-layouts.app>
