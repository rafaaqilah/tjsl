@php use App\Support\Fungsi; @endphp
<x-layouts.app :judul="'Penyaluran '.$k->no_kontrak" :subjudul="$k->nama_mitra.' · '.Fungsi::tanggal($d->tanggal, 'd F Y')">
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <x-tombol :href="route('penyaluran', ['tahun' => $d->tanggal->year])" varian="sekunder" ikon="kembali">Kembali ke daftar penyaluran</x-tombol>
        <x-tombol :href="route('kontrak.lihat', $k)" varian="sekunder">Lihat kontrak</x-tombol>
        <x-tombol :href="route('kartu-piutang', ['kontrak' => $k->no_kontrak])" varian="sekunder">Kartu piutang</x-tombol>
    </div>

    <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        <div class="rp-kartu-ringkas" style="background:#FFFFFF; box-shadow: inset 0 0 0 1px #E2E8F0">
            <p class="rp-kr-label" style="color:#1B2A6B">Jumlah disalurkan</p>
            <p class="rp-kr-nilai" style="color:#1B2A6B">{{ Fungsi::rupiah($d->jumlah) }}</p>
            <p class="rp-kr-ket">{{ Fungsi::tanggal($d->tanggal, 'd F Y') }}</p>
        </div>
        <div class="rp-kartu-ringkas" style="background:#FFFFFF; box-shadow: inset 0 0 0 1px #E2E8F0">
            <p class="rp-kr-label" style="color:#1B2A6B">Penerima</p>
            <p class="rp-kr-nilai" style="color:#1B2A6B; font-size: 1.125rem">{{ $d->atas_nama ?: $k->nama_mitra }}</p>
            <p class="rp-kr-ket">{{ trim($d->bank_tujuan.' '.$d->no_rekening_tujuan) ?: '–' }}</p>
        </div>
        <div class="rp-kartu-ringkas" style="background:#FFFFFF; box-shadow: inset 0 0 0 1px #E2E8F0">
            <p class="rp-kr-label" style="color:#1B2A6B">Jurnal</p>
            <p class="rp-kr-nilai" style="color:#1B2A6B; font-size: 1.125rem">{{ $d->jurnal?->no_bukti ?? 'Belum dijurnal' }}</p>
            <p class="rp-kr-ket">{{ $d->pencatat ? 'Dicatat oleh '.$d->pencatat->nama : '–' }}</p>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <x-kartu judul="Data penyaluran">
            <dl class="text-sm">
                @foreach ([
                    ['Tanggal', Fungsi::tanggal($d->tanggal)], ['Jumlah', Fungsi::rupiah($d->jumlah)], ['Dari rekening', $d->rekening?->nama ?? '–'],
                    ['Bank tujuan', $d->bank_tujuan ?: '–'], ['No. rekening tujuan', $d->no_rekening_tujuan ?: '–'], ['Atas nama', $d->atas_nama ?: '–'],
                    ['No. referensi', $d->no_referensi ?: '–'],
                ] as [$lbl, $isi])
                    <div class="flex justify-between gap-4 border-b border-slate-100 py-2"><dt class="text-slate-500">{{ $lbl }}</dt><dd class="text-right font-medium text-slate-800">{{ $isi }}</dd></div>
                @endforeach
            </dl>
        </x-kartu>

        <x-kartu judul="Kontrak">
            <dl class="text-sm">
                @foreach ([
                    ['No. kontrak', $k->no_kontrak], ['Nama mitra', $k->nama_mitra], ['Sektor', $k->sektor ?: '–'], ['Lokasi', trim($k->kabupaten.', '.$k->provinsi, ', ')],
                    ['Pinjaman', Fungsi::rupiah($k->pinjaman)], ['Cicilan per bulan', Fungsi::rupiah($k->angsuran_bulanan)], ['Status kontrak', $k->status],
                ] as [$lbl, $isi])
                    <div class="flex justify-between gap-4 border-b border-slate-100 py-2"><dt class="text-slate-500">{{ $lbl }}</dt><dd class="text-right font-medium text-slate-800">{{ $isi }}</dd></div>
                @endforeach
            </dl>
        </x-kartu>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <x-kartu judul="Bukti transfer">
            @if ($d->file_bukti)
                <a href="{{ route('penyaluran.bukti', $d) }}" target="_blank" rel="noopener" class="block">
                    <img src="{{ route('penyaluran.bukti', $d) }}" alt="Bukti transfer {{ $k->no_kontrak }}" class="rounded-xl" style="max-height: 320px; max-width: 100%; box-shadow: inset 0 0 0 1px #E2E8F0"
                         onerror="this.replaceWith(Object.assign(document.createElement('p'), { className: 'text-sm text-slate-500', textContent: 'File bukti tidak dapat ditampilkan.' }))">
                </a>
                <a href="{{ route('penyaluran.bukti', $d) }}" target="_blank" rel="noopener" class="tautan mt-2 inline-block text-xs">Buka ukuran penuh</a>
            @else
                <p class="text-sm text-slate-500">Tidak ada bukti transfer yang diunggah.</p>
            @endif
        </x-kartu>

        <x-kartu judul="Jurnal penyaluran" rapat>
            @if ($d->jurnal)
                <div class="overflow-x-auto">
                    <table class="tabel">
                        <thead><tr><th>Akun</th><th class="angka">Debet</th><th class="angka">Kredit</th></tr></thead>
                        <tbody>
                            @foreach ($d->jurnal->detail as $b)
                                <tr>
                                    <td><span class="font-mono text-xs">{{ $b->kode_akun }}</span> {{ $b->akun?->nama }}</td>
                                    <td class="angka">{{ Fungsi::sen($b->debet) ? Fungsi::angka($b->debet) : '–' }}</td>
                                    <td class="angka">{{ Fungsi::sen($b->kredit) ? Fungsi::angka($b->kredit) : '–' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="px-6 py-5 text-sm text-slate-500">Belum dijurnal.</p>
            @endif
        </x-kartu>
    </div>
</x-layouts.app>
