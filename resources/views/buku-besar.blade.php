@php use App\Support\Fungsi; @endphp
<x-layouts.app judul="Buku Besar" :subjudul="$akun ? $akun->kode.' · '.$akun->nama.' · '.Fungsi::tanggal($dari).' s.d. '.Fungsi::tanggal($sampai) : ''">
    <x-kartu rapat>
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-slate-100 px-6 py-4 print:hidden">
            <x-field name="akun" label="Akun" jenis="select" :kosong="false" :value="$akun?->kode" :opsi="$pilihanAkun" class="w-80" />
            <x-field name="dari" label="Dari" jenis="date" :value="$dari" />
            <x-field name="sampai" label="Sampai" jenis="date" :value="$sampai" />
            <x-tombol type="submit" ikon="cari">Tampilkan</x-tombol>
            <x-tombol type="button" varian="sekunder" ikon="cetak" x-data x-on:click="window.print()">Cetak</x-tombol>
            <x-tombol :href="request()->fullUrlWithQuery(['unduh' => 'excel'])" varian="sukses" ikon="unduh">Unduh Excel</x-tombol>
        </form>
        @if ($buku)
            <x-laporan.kop judul="Buku Besar" :periode="$akun->kode.' · '.$akun->nama.' — Periode '.Fungsi::tanggal($dari, 'd F Y').' s.d. '.Fungsi::tanggal($sampai, 'd F Y')" class="mb-4" />
            <div class="overflow-x-auto">
                <table class="tabel">
                    <thead><tr><th>Tanggal</th><th>No bukti</th><th>Jenis</th><th>Kontrak</th><th>Keterangan</th><th class="angka">Debet</th><th class="angka">Kredit</th><th class="angka">Saldo</th></tr></thead>
                    <tbody>
                        <tr class="bg-slate-50 font-semibold"><td colspan="7">Saldo awal</td><td class="angka">{{ Fungsi::angka($buku['saldo_awal']) }}</td></tr>
                        @forelse ($buku['baris'] as $b)
                            <tr>
                                <td class="whitespace-nowrap">{{ Fungsi::tanggal($b['tanggal']) }}</td>
                                <td><a class="tautan font-mono text-xs" href="{{ route('jurnal', ['lihat' => $b['id'], 'dari' => $b['tanggal'], 'sampai' => $b['tanggal']]) }}">{{ $b['no_bukti'] }}</a></td>
                                <td>{{ $b['jenis'] }}</td>
                                <td>{{ $b['no_kontrak'] ?? '–' }}</td>
                                <td class="max-w-72 text-xs text-slate-600">{{ $b['keterangan'] }}</td>
                                <td class="angka">{{ $b['debet_sen'] ? Fungsi::angka($b['debet_sen']) : '' }}</td>
                                <td class="angka">{{ $b['kredit_sen'] ? Fungsi::angka($b['kredit_sen']) : '' }}</td>
                                <td class="angka">{{ Fungsi::angka($b['saldo']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="py-8 text-center text-slate-500">Tidak ada mutasi pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-50 font-semibold">
                        <tr><td colspan="5" class="px-3 py-2.5">Jumlah mutasi · saldo akhir</td><td class="angka px-3">{{ Fungsi::angka($buku['total_debet']) }}</td><td class="angka px-3">{{ Fungsi::angka($buku['total_kredit']) }}</td><td class="angka px-3">{{ Fungsi::angka($buku['saldo_akhir']) }}</td></tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-kartu>
</x-layouts.app>
