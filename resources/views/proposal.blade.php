@php
    use App\Support\Fungsi;
    $ops = auth()->user()->punyaPeran('Staf Operasional');
    $PC = \App\Http\Controllers\ProposalController::class;
    $warnaKelompok = [
        'menunggu' => ['#FFF7E6', '#B45309', '#FDE7B0'],
        'diterima' => ['#E8F8EF', '#047857', '#BBE9CF'],
        'ditolak' => ['#FDECEE', '#BE123C', '#F8C9D0'],
    ];
    $ubah = $ubah ?? null;
@endphp
<x-layouts.app judul="Proposal">
    <div>
        @if (($halaman ?? 'daftar') === 'form')
            <div class="mb-6"><x-tombol :href="route('proposal')" varian="sekunder" ikon="kembali">Kembali ke daftar proposal</x-tombol></div>
            <x-wizard :action="$ubah ? route('proposal.ubah', $ubah) : route('proposal.simpan')" :judul="$ubah ? 'Ubah proposal '.$ubah->nomor : 'Entry proposal'"
                      :langkah="['Pengajuan', 'Identitas pemohon', 'Usaha & lokasi']" :batal="route('proposal')" :simpan="$ubah ? 'Simpan perubahan' : 'Simpan proposal'"
                      :kolom="[1 => ['tanggal', 'jenis', 'nilai_pengajuan'], 2 => ['nama', 'no_ktp', 'no_telp', 'alamat'], 3 => ['nama_usaha', 'sektor', 'provinsi', 'kabupaten', 'alamat_usaha']]">
                <div x-ref="l1" x-show="langkah === 1">
                    <div class="rp-grid rp-3">
                        <x-field name="tanggal" label="Tanggal terima" jenis="date" wajib :value="$ubah?->tanggal?->toDateString() ?? now()->toDateString()" :max="now()->toDateString()" />
                        <x-field name="jenis" label="Jenis" jenis="select" wajib :kosong="false" :value="$ubah?->jenis" :opsi="['Baru' => 'Baru', 'Lanjutan' => 'Lanjutan']" />
                        <x-field name="nilai_pengajuan" label="Jumlah pengajuan" jenis="uang" wajib :value="$ubah?->nilai_pengajuan" />
                    </div>
                </div>
                <div x-ref="l2" x-show="langkah === 2" x-cloak>
                    <div class="rp-grid rp-3">
                        <x-field name="nama" label="Nama pemohon" wajib :value="$ubah?->nama" />
                        <x-field name="no_ktp" label="No. KTP" inputmode="numeric" :value="$ubah?->no_ktp" />
                        <x-field name="no_telp" label="No. telepon / WhatsApp" :value="$ubah?->no_telp" />
                        <x-field name="alamat" label="Alamat rumah" class="rp-penuh" :value="$ubah?->alamat" />
                    </div>
                </div>
                <div x-ref="l3" x-show="langkah === 3" x-cloak>
                    <div class="rp-grid">
                        <x-field name="nama_usaha" label="Nama usaha" :value="$ubah?->nama_usaha" />
                        <x-field name="sektor" label="Sektor usaha" jenis="select" wajib :value="$ubah?->sektor" :opsi="array_combine(config('tjsl.sektor'), config('tjsl.sektor'))" />
                        <x-pilih-wilayah :provinsi="$ubah?->provinsi" :kabupaten="$ubah?->kabupaten" />
                        <x-field name="alamat_usaha" label="Alamat usaha" class="rp-penuh" :value="$ubah?->alamat_usaha" />
                    </div>
                </div>
            </x-wizard>
        @elseif (($halaman ?? 'daftar') === 'keputusan' && $ops)
            @php
                $survei = $putus->survei->first();
                $nilaiAwal = $putus->nilai_disetujui ?? $survei?->nilai_rekomendasi ?? $putus->nilai_pengajuan;
                $keputusanAwal = old('keputusan', in_array($putus->status, ['Diterima', 'Ditolak'], true) ? $putus->status : '');
            @endphp
            <div class="mb-6"><x-tombol :href="route('proposal')" varian="sekunder" ikon="kembali">Kembali ke daftar proposal</x-tombol></div>
            <div class="grid gap-6 xl:grid-cols-3">
                <x-kartu judul="Data proposal" keterangan="{{ $putus->nomor }} · diterima {{ Fungsi::tanggal($putus->tanggal) }}">
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between gap-4"><dt class="text-slate-500">Pemohon</dt><dd class="text-right font-semibold text-navy-800">{{ $putus->nama }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-slate-500">Usaha</dt><dd class="text-right">{{ $putus->nama_usaha ?? '–' }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-slate-500">Wilayah</dt><dd class="text-right">{{ $putus->kabupaten }}, {{ $putus->provinsi }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-slate-500">Sektor · jenis</dt><dd class="text-right">{{ $putus->sektor }} · {{ $putus->jenis }}</dd></div>
                        <div class="flex justify-between gap-4 border-t border-slate-100 pt-2"><dt class="text-slate-500">Jumlah pengajuan</dt><dd class="text-right font-semibold tabular-nums text-navy-800">{{ Fungsi::rupiah($putus->nilai_pengajuan) }}</dd></div>
                    </dl>
                </x-kartu>
                <x-kartu judul="Hasil survei terakhir" keterangan="Bahan pertimbangan, keputusan akhir oleh Manager">
                    @if ($survei)
                        <dl class="space-y-2 text-sm">
                            <div class="flex justify-between gap-4"><dt class="text-slate-500">Tanggal · petugas</dt><dd class="text-right">{{ Fungsi::tanggal($survei->tanggal) }} · {{ $survei->nama_petugas }}</dd></div>
                            <div class="flex justify-between gap-4 border-t border-slate-100 pt-2"><dt class="text-slate-500">Usulan pinjaman</dt><dd class="text-right font-semibold tabular-nums text-navy-800">{{ $survei->nilai_rekomendasi ? Fungsi::rupiah($survei->nilai_rekomendasi) : '–' }}</dd></div>
                        </dl>
                        @if ($survei->catatan)<p class="mt-3 rounded-xl bg-slate-50 px-3 py-2 text-sm text-slate-600">{{ $survei->catatan }}</p>@endif
                    @endif
                </x-kartu>
                <x-kartu judul="Catat keputusan" keterangan="Keputusan akhir dari Manager, dicatat oleh Staf Operasional">
                    <form method="POST" action="{{ route('proposal.keputusan.simpan', $putus) }}" class="space-y-4" x-data="{ kirim: false, keputusan: {{ Js::from($keputusanAwal) }} }" x-on:submit="kirim = true"
                          data-judul="Simpan keputusan?" data-konfirmasi="Pastikan keputusan ini sesuai keputusan Manager.">
                        @csrf
                        <div>
                            <span class="mb-1.5 block text-sm font-medium text-slate-700">Keputusan <span class="text-inti-600">*</span></span>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl px-3 py-3 text-sm font-semibold transition"
                                       :style="keputusan === 'Diterima' ? 'background:#E8F8EF;color:#047857;box-shadow:inset 0 0 0 2px #047857' : 'background:#F8FAFC;color:#334155;box-shadow:inset 0 0 0 1px #CBD5E1'">
                                    <input type="radio" name="keputusan" value="Diterima" x-model="keputusan" required class="sr-only"> Diterima
                                </label>
                                <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl px-3 py-3 text-sm font-semibold transition"
                                       :style="keputusan === 'Ditolak' ? 'background:#FDECEE;color:#BE123C;box-shadow:inset 0 0 0 2px #BE123C' : 'background:#F8FAFC;color:#334155;box-shadow:inset 0 0 0 1px #CBD5E1'">
                                    <input type="radio" name="keputusan" value="Ditolak" x-model="keputusan" class="sr-only"> Ditolak
                                </label>
                            </div>
                            @error('keputusan')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                        </div>
                        <x-field name="tanggal_keputusan" label="Tanggal keputusan" jenis="date" wajib :value="$putus->tanggal_keputusan?->toDateString() ?? now()->toDateString()"
                                 :max="now()->toDateString()" :min="$survei?->tanggal?->toDateString()" hint="Tidak boleh sebelum tanggal survei" />
                        <div x-show="keputusan === 'Diterima'" x-cloak>
                            <x-field name="nilai_disetujui" label="Nilai yang disetujui" jenis="uang" :value="$nilaiAwal" x-bind:required="keputusan === 'Diterima'"
                                     hint="Maksimal {{ Fungsi::rupiah((string) config('tjsl.maks_pinjaman')) }}. Terisi dari usulan pinjaman survei / jumlah pengajuan, ubah sesuai keputusan." />
                        </div>
                        <x-field name="catatan_kelayakan" label="Catatan / alasan" jenis="textarea" :value="$putus->catatan_kelayakan" x-bind:required="keputusan === 'Ditolak'"
                                 hint="Wajib diisi bila ditolak" />
                        <div class="flex justify-end gap-3 pt-2">
                            <x-tombol :href="route('proposal')" varian="sekunder">Batal</x-tombol>
                            <x-tombol type="submit" ikon="centang" x-bind:disabled="kirim || ! keputusan">Simpan keputusan</x-tombol>
                        </div>
                    </form>
                </x-kartu>
            </div>
        @else
        @php
            $kelompokAktif = $filter['kelompok'] ?? null;
            $saring = fn (array $q) => route('proposal', array_filter(array_merge(['tahun' => $filter['tahun'] ?? null, 'cari' => $filter['cari'] ?? null], $q)));
            $kartu = [
                [null, 'Semua proposal', $jumlahSemua, 'Seluruh calon Mitra Binaan', ['#FFFFFF', '#1B2A6B', '#E2E8F0'], []],
                ['menunggu', 'Menunggu Survei', $jumlahKelompok['menunggu'], 'Belum diputuskan', $warnaKelompok['menunggu'], ['kelompok' => 'menunggu']],
                ['diterima', 'Diterima', $jumlahKelompok['diterima'], 'Disetujui untuk dibuatkan kontrak', $warnaKelompok['diterima'], ['kelompok' => 'diterima']],
                ['ditolak', 'Ditolak', $jumlahKelompok['ditolak'], 'Tidak disetujui', $warnaKelompok['ditolak'], ['kelompok' => 'ditolak']],
            ];
        @endphp
        @if ($ops)<x-tombol :href="route('proposal.tambah')" ikon="tambah" class="mb-6">Entry proposal</x-tombol>@endif

        <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($kartu as [$kunci, $label, $jumlah, $ket, [$latar, $teks, $garis], $q])
                @php $dipilih = $kunci === $kelompokAktif; @endphp
                <a href="{{ $saring($q) }}" class="rp-kartu-ringkas" style="background: {{ $latar }}; box-shadow: inset 0 0 0 {{ $dipilih ? '2px '.$teks : '1px '.$garis }}">
                    <p class="rp-kr-label" style="color: {{ $teks }}">{{ $label }}</p>
                    <p class="rp-kr-nilai" style="color: {{ $teks }}">{{ $jumlah }}</p>
                    <p class="rp-kr-ket">{{ $ket }}</p>
                </a>
            @endforeach
        </div>

        <x-kartu rapat>
            <form method="GET" class="rp-filter border-b border-slate-100 px-6 py-4">
                <x-field name="cari" label="Cari" :value="$filter['cari'] ?? null" placeholder="Nomor atau nama" class="w-56" />
                <x-field name="kelompok" label="Status" jenis="select" kosong="Semua" :value="$kelompokAktif" :opsi="['menunggu' => 'Menunggu Survei', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak']" class="w-48" />
                <x-field name="tahun" label="Tahun" jenis="number" :value="$filter['tahun'] ?? null" class="w-28" />
                <x-tombol-filter />
            </form>

                {{-- ================= DATA PROPOSAL (Diterima & Ditolak) ================= --}}
                <div class="overflow-x-auto">
                    <table class="tabel">
                        <thead><tr><th>No. proposal</th><th>Pemohon / usaha</th><th>Wilayah</th><th class="angka">Jumlah pengajuan</th><th class="angka">Nilai disetujui</th><th>Status seleksi</th><th class="aksi">Aksi</th></tr></thead>
                        <tbody>
                            @forelse ($daftarProposal as $p)
                                @php $kel = $PC::kelompok($p->status); [$latar, $teks, $garis] = $warnaKelompok[$kel]; @endphp
                                <tr>
                                    <td class="whitespace-nowrap"><a href="{{ route('proposal.lihat', $p) }}" class="tautan font-mono text-xs">{{ $p->nomor }}</a><p class="rp-sub">{{ Fungsi::tanggal($p->tanggal) }} · {{ $p->jenis }}</p></td>
                                    <td style="min-width: 170px"><a href="{{ route('proposal.lihat', $p) }}" class="rp-utama hover:underline">{{ $p->nama }}</a><p class="rp-sub">{{ $p->nama_usaha ? $p->nama_usaha.' · ' : '' }}{{ $p->sektor }}</p></td>
                                    <td style="min-width: 130px">{{ $p->kabupaten }}<p class="rp-sub">{{ $p->provinsi }}</p></td>
                                    <td class="angka">{{ Fungsi::angka($p->nilai_pengajuan) }}</td>
                                    <td class="angka font-semibold" style="color:#172B66">{{ $p->nilai_disetujui ? Fungsi::angka($p->nilai_disetujui) : '–' }}</td>
                                    <td style="min-width: 170px">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold" style="background: {{ $latar }}; color: {{ $teks }}; box-shadow: inset 0 0 0 1px {{ $garis }}">
                                            <span class="h-1.5 w-1.5 rounded-full" style="background: {{ $teks }}; margin-right: 6px"></span>{{ $PC::label($p->status) }}
                                        </span>
                                    </td>
                                    <td class="aksi">
                                        @if ($ops)
                                            <div class="rp-aksi">
                                                <a href="{{ route('proposal.lihat', $p) }}" class="tautan text-xs">Lihat</a>
                                                <span class="rp-pemisah">|</span>
                                                <a href="{{ route('proposal.edit', $p) }}" class="tautan text-xs">Ubah</a>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="py-10 text-center text-slate-500">Belum ada proposal.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="px-6 py-4">{{ $daftarProposal->links() }}</div>
        </x-kartu>
        @endif
    </div>
</x-layouts.app>
