@php
    use App\Support\Fungsi;
    $ops = auth()->user()->punyaPeran('Staf Operasional');
    $warna = ['menunggu' => ['#FFF7E6', '#B45309', '#FDE7B0'], 'diterima' => ['#E8F8EF', '#047857', '#BBE9CF'], 'ditolak' => ['#FDECEE', '#BE123C', '#F8C9D0']];
    [$latar, $teks, $garis] = $warna[$kelompok] ?? $warna['menunggu'];
    $sv = $p->survei->first();
    $k = $p->kontrak;
    $sudahPutus = in_array($p->status, ['Diterima', 'Ditolak', 'Dikontrakkan'], true);
    $tahap = [
        ['Proposal diterima', Fungsi::tanggal($p->tanggal), true],
        ['Survei', $sv ? Fungsi::tanggal($sv->tanggal) : 'Belum', (bool) $sv],
        ['Keputusan', $sudahPutus ? $label.($p->tanggal_keputusan ? ' · '.Fungsi::tanggal($p->tanggal_keputusan) : '') : 'Belum', $sudahPutus],
        ['Kontrak', $k ? $k->no_kontrak : 'Belum', (bool) $k],
    ];
@endphp
<x-layouts.app :judul="'Proposal '.$p->nomor" :subjudul="$p->nama.($p->nama_usaha ? ' · '.$p->nama_usaha : '')">
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <x-tombol :href="url()->previous() !== url()->current() ? url()->previous() : route('proposal')" varian="sekunder" ikon="kembali">Kembali</x-tombol>
        @if ($ops)
            <x-tombol :href="route('proposal.edit', $p)" varian="sekunder">Ubah proposal</x-tombol>
            @if (! $sv && ! $sudahPutus)
                <x-tombol :href="route('survei.tambah', ['proposal' => $p->id])" ikon="tambah">Catat survei</x-tombol>
            @elseif ($sv && ! $k && in_array($p->status, ['Diajukan', 'Disurvei', 'Layak', 'Tidak Layak'], true))
                <x-tombol :href="route('survei', ['tab' => 'keputusan', 'buka' => $p->id])" ikon="centang">Tinjau &amp; putuskan</x-tombol>
            @elseif ($p->status === 'Diterima' && ! $k)
                <x-tombol :href="route('kontrak.tambah', ['proposal' => $p->id])" ikon="tambah">Buat kontrak</x-tombol>
            @endif
            @if (in_array($p->status, ['Diterima', 'Ditolak'], true) && ! $k)
                <x-tombol :href="route('proposal.keputusan', $p)" varian="sekunder">Ubah keputusan</x-tombol>
            @endif
        @endif
        @if ($k)<x-tombol :href="route('kontrak.lihat', $k)" varian="sekunder">Lihat kontrak {{ $k->no_kontrak }}</x-tombol>@endif
    </div>

    {{-- Alur --}}
    <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($tahap as $i => [$judulT, $isiT, $selesai])
            <div class="rp-kartu-ringkas" style="background: {{ $selesai ? '#FFFFFF' : '#F8FAFC' }}; box-shadow: inset 0 0 0 1px {{ $selesai ? '#C7D2EE' : '#E2E8F0' }}">
                <div class="rp-kr-atas">
                    <p class="rp-kr-label" style="color: {{ $selesai ? '#1B2A6B' : '#94A3B8' }}">{{ $i + 1 }}. {{ $judulT }}</p>
                    <span class="rp-kr-lencana" style="{{ $selesai ? 'background:#ECFDF5;color:#047857' : 'background:#F1F5F9;color:#94A3B8' }}">{{ $selesai ? '✓' : '–' }}</span>
                </div>
                <p class="mt-2 text-sm font-semibold" style="color: {{ $selesai ? '#172B66' : '#94A3B8' }}">{{ $isiT }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <x-kartu judul="Data proposal">
            <x-slot:aksi>
                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold" style="background: {{ $latar }}; color: {{ $teks }}; box-shadow: inset 0 0 0 1px {{ $garis }}">{{ $label }}</span>
            </x-slot:aksi>
            <dl class="text-sm">
                @foreach ([
                    ['No. proposal', $p->nomor], ['Tanggal terima', Fungsi::tanggal($p->tanggal)], ['Jenis', $p->jenis], ['Jumlah pengajuan', Fungsi::rupiah($p->nilai_pengajuan)],
                    ['Nama pemohon', $p->nama], ['No. KTP', $p->no_ktp ?: '–'], ['No. telepon', $p->no_telp ?: '–'], ['Alamat rumah', $p->alamat ?: '–'],
                    ['Nama usaha', $p->nama_usaha ?: '–'], ['Sektor usaha', $p->sektor ?: '–'], ['Lokasi', trim($p->kabupaten.', '.$p->provinsi, ', ')], ['Alamat usaha', $p->alamat_usaha ?: '–'],
                ] as [$lbl, $isi])
                    <div class="flex justify-between gap-4 border-b border-slate-100 py-2"><dt class="text-slate-500">{{ $lbl }}</dt><dd class="text-right font-medium text-slate-800">{{ $isi }}</dd></div>
                @endforeach
            </dl>
        </x-kartu>

        <div class="space-y-6">
            <x-kartu judul="Hasil survei" :keterangan="$p->survei->count() > 1 ? $p->survei->count().' kali survei · ditampilkan yang terakhir' : null">
                @if ($sv)
                    <dl class="text-sm">
                        @foreach ([
                            ['Tanggal survei', Fungsi::tanggal($sv->tanggal)], ['Petugas', $sv->nama_petugas], ['Mulai usaha', $sv->mulai_usaha ? Fungsi::tanggal($sv->mulai_usaha) : '–'],
                            ['Usulan pinjaman', $sv->nilai_rekomendasi ? Fungsi::rupiah($sv->nilai_rekomendasi) : '–'],
                        ] as [$lbl, $isi])
                            <div class="flex justify-between gap-4 border-b border-slate-100 py-2"><dt class="text-slate-500">{{ $lbl }}</dt><dd class="text-right font-medium text-slate-800">{{ $isi }}</dd></div>
                        @endforeach
                    </dl>
                    @if ($sv->catatan)<div class="rp-kotak-info mt-3 text-sm text-slate-700"><p class="rp-kotak-judul">Catatan kondisi usaha</p>{{ $sv->catatan }}</div>@endif
                @else
                    <p class="text-sm text-slate-500">Belum disurvei.</p>
                @endif
            </x-kartu>

            <x-kartu judul="Keputusan">
                @if ($sudahPutus)
                    <dl class="text-sm">
                        @foreach ([
                            ['Hasil', $label], ['Tanggal keputusan', $p->tanggal_keputusan ? Fungsi::tanggal($p->tanggal_keputusan) : '–'],
                            ['Nilai disetujui', $p->nilai_disetujui ? Fungsi::rupiah($p->nilai_disetujui) : '–'], ['Dicatat oleh', $p->penilai?->nama ?? '–'],
                        ] as [$lbl, $isi])
                            <div class="flex justify-between gap-4 border-b border-slate-100 py-2"><dt class="text-slate-500">{{ $lbl }}</dt><dd class="text-right font-medium text-slate-800">{{ $isi }}</dd></div>
                        @endforeach
                    </dl>
                    @if ($p->catatan_kelayakan)<div class="rp-kotak-info mt-3 text-sm text-slate-700"><p class="rp-kotak-judul">Catatan keputusan</p>{{ $p->catatan_kelayakan }}</div>@endif
                @else
                    <p class="text-sm text-slate-500">Belum diputuskan.</p>
                @endif
            </x-kartu>

            @if ($k)
                <x-kartu judul="Kontrak">
                    <dl class="text-sm">
                        @foreach ([
                            ['No. kontrak', $k->no_kontrak], ['Tanggal kontrak', Fungsi::tanggal($k->tanggal_kontrak)], ['Pinjaman', Fungsi::rupiah($k->pinjaman)],
                            ['Lama', $k->lama_bulan.' bulan'], ['Status', $k->status],
                        ] as [$lbl, $isi])
                            <div class="flex justify-between gap-4 border-b border-slate-100 py-2"><dt class="text-slate-500">{{ $lbl }}</dt><dd class="text-right font-medium text-slate-800">{{ $isi }}</dd></div>
                        @endforeach
                    </dl>
                </x-kartu>
            @endif
        </div>
    </div>
</x-layouts.app>
