@php use App\Support\Fungsi; $ops = auth()->user()->punyaPeran('Staf Operasional'); @endphp
<x-layouts.app judul="Survei" subjudul="Hasil survei lapangan calon Mitra Binaan">
    @if (($halaman ?? 'daftar') === 'form')
        <div class="mb-6"><x-tombol :href="route('survei')" varian="sekunder" ikon="kembali">Kembali ke riwayat survei</x-tombol></div>
        @if ($proposalMenunggu->isEmpty())
            <x-kartu judul="Entry hasil survei" class="mb-6"><p class="text-sm text-slate-500">Tidak ada proposal yang menunggu survei.</p></x-kartu>
        @else
            <x-wizard :action="route('survei.simpan')" judul="Entry hasil survei" :langkah="['Proposal & petugas', 'Hasil survei']" :batal="route('survei')" simpan="Simpan hasil survei"
                      :kolom="[1 => ['id_proposal', 'tanggal', 'petugas', 'petugas_2'], 2 => ['mulai_usaha', 'nilai_rekomendasi', 'catatan']]">
                <div x-ref="l1" x-show="langkah === 1">
                    <div class="rp-grid">
                        <x-field name="id_proposal" label="Proposal" jenis="select" wajib :value="$pilihProposal" data-cari="Cari nomor, nama, wilayah…"
                            :opsi="$proposalMenunggu->mapWithKeys(fn ($p) => [$p->id => $p->nomor.' · '.$p->nama.' · '.$p->kabupaten.' · '.Fungsi::rupiah($p->nilai_pengajuan)])->all()"
                            :data-opsi="$proposalMenunggu->mapWithKeys(fn ($p) => [$p->id => ['data-tanggal' => $p->tanggal->toDateString()]])->all()" />
                        <x-field name="tanggal" label="Tanggal survei" jenis="date" wajib :value="now()->toDateString()" :max="now()->toDateString()" data-min-dari="#f-id_proposal" />
                    <div class="rp-penuh" x-data="{ dua: {{ old('petugas_2') ? 'true' : 'false' }} }">
                        <label for="f-petugas" class="mb-1.5 block text-sm font-medium text-slate-700">Petugas survei <span class="text-inti-600">*</span></label>
                        <div class="flex flex-wrap items-start gap-2">
                            <input id="f-petugas" name="petugas" required maxlength="100" value="{{ old('petugas', auth()->user()->nama) }}" placeholder="Nama petugas 1"
                                   @if ($errors->has('petugas')) aria-invalid="true" @endif
                                   class="block min-h-11 flex-1 rounded-xl border-0 bg-isian px-3.5 text-sm shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-navy-600" style="min-width: 180px">
                            <template x-if="dua">
                                <div class="flex flex-1 items-center gap-2" style="min-width: 180px">
                                    <input id="f-petugas_2" name="petugas_2" maxlength="100" value="{{ old('petugas_2') }}" placeholder="Nama petugas 2"
                                           class="block min-h-11 w-full rounded-xl border-0 bg-isian px-3.5 text-sm shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-navy-600">
                                    <button type="button" x-on:click="dua = false" class="rounded-full px-2 text-lg text-slate-400 hover:text-inti-600" title="Hapus petugas 2" aria-label="Hapus petugas 2">✕</button>
                                </div>
                            </template>
                            <button type="button" x-show="! dua" x-on:click="dua = true; $nextTick(() => document.getElementById('f-petugas_2')?.focus())"
                                    class="inline-flex min-h-11 items-center gap-1 rounded-xl px-4 text-sm font-semibold text-navy-700" style="box-shadow: inset 0 0 0 1px #CBD5E1">+ Petugas</button>
                        </div>
                        @error('petugas')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                        @error('petugas_2')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                    </div>
                    </div>
                </div>
                <div x-ref="l2" x-show="langkah === 2" x-cloak>
                    <div class="rp-grid">
                        <x-field name="mulai_usaha" label="Mulai usaha" jenis="date" :max="now()->toDateString()" />
                        <x-field name="nilai_rekomendasi" label="Usulan pinjaman" jenis="uang" />
                        <x-field name="catatan" label="Catatan kondisi usaha" jenis="textarea" baris="3" class="rp-penuh" />
                    </div>
                </div>
            </x-wizard>
        @endif
    @else
    @php
        $idBuka = (int) (old('id_putus') ?: request('buka'));
        $tabSurvei = ['survei' => ['Perlu disurvei', $perluSurvei->count()], 'keputusan' => ['Menunggu keputusan', $menungguKeputusan->count()], 'riwayat' => ['Riwayat survei', $daftarSurvei->total()]];
        $keTab = fn ($t) => route('survei', array_filter(['tab' => $t, 'cari' => $cari, 'tahun' => $tahun]));
    @endphp
    @if ($ops)<x-tombol :href="route('survei.tambah')" ikon="tambah" class="mb-6">Entry hasil survei</x-tombol>@endif

    <x-kartu rapat>
        <div class="flex flex-wrap items-end gap-2 border-b border-slate-100 px-6 pt-4">
            @foreach ($tabSurvei as $nilai => [$label, $jml])
                @php $ini = $tab === $nilai; @endphp
                <a href="{{ $keTab($nilai) }}" class="-mb-px inline-flex items-center gap-2 px-4 py-3 text-sm font-semibold"
                   style="{{ $ini ? 'color:#1B2A6B;box-shadow:inset 0 -3px 0 #1B3488' : 'color:#64748B' }}">
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-xs" style="{{ $ini ? 'background:#1B2A6B;color:#fff' : 'background:#E2E8F0;color:#475569' }}">{{ $loop->iteration }}</span>
                    {{ $label }}
                    <span class="rounded-full px-2 text-xs" style="{{ $ini ? 'background:#EEF1F8;color:#1B2A6B' : 'background:#F1F5F9;color:#475569' }}">{{ $jml }}</span>
                </a>
            @endforeach
        </div>
        <form method="GET" class="rp-filter border-b border-slate-100 px-6 py-4">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <x-field name="cari" label="Cari" :value="$cari" placeholder="Nomor atau nama" class="w-56" />
            @if ($tab === 'riwayat')<x-field name="tahun" label="Tahun" jenis="number" :value="$tahun" class="w-28" />@endif
            <x-tombol-filter />
        </form>

        @if ($tab === 'survei')
            <div class="overflow-x-auto">
                <table class="tabel">
                    <thead><tr><th>No. proposal</th><th>Pemohon</th><th>Wilayah</th><th class="angka">Jumlah pengajuan</th><th class="aksi">Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($perluSurvei as $p)
                            <tr>
                                <td class="whitespace-nowrap"><a href="{{ route('proposal.lihat', $p) }}" class="tautan font-mono text-xs">{{ $p->nomor }}</a><p class="rp-sub">{{ Fungsi::tanggal($p->tanggal) }}</p></td>
                                <td style="min-width: 170px"><a href="{{ route('proposal.lihat', $p) }}" class="rp-utama hover:underline">{{ $p->nama }}</a><p class="rp-sub">{{ $p->nama_usaha ? $p->nama_usaha.' · ' : '' }}{{ $p->sektor }}</p></td>
                                <td>{{ $p->kabupaten }}<p class="rp-sub">{{ $p->provinsi }}</p></td>
                                <td class="angka">{{ Fungsi::angka($p->nilai_pengajuan) }}</td>
                                <td class="aksi">
                                    <div class="rp-aksi">
                                        <a href="{{ route('proposal.lihat', $p) }}" class="tautan text-xs">Lihat</a>
                                        @if ($ops)<span class="rp-pemisah">|</span><a href="{{ route('survei.tambah', ['proposal' => $p->id]) }}" class="tautan text-xs font-semibold">Catat survei</a>@endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-10 text-center text-slate-500">Tidak ada proposal yang perlu disurvei.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @elseif ($tab === 'keputusan')
            <div class="overflow-x-auto">
                <table class="tabel">
                    <thead><tr><th>No. proposal</th><th>Pemohon</th><th>Tanggal survei</th><th class="angka">Jumlah pengajuan</th><th class="angka">Usulan pinjaman</th><th class="aksi">Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($menungguKeputusan as $p)
                            @php $sv = $p->survei->first(); @endphp
                            <tr>
                                <td class="whitespace-nowrap"><a href="{{ route('proposal.lihat', $p) }}" class="tautan font-mono text-xs">{{ $p->nomor }}</a><p class="rp-sub">{{ Fungsi::tanggal($p->tanggal) }}</p></td>
                                <td style="min-width: 170px"><a href="{{ route('proposal.lihat', $p) }}" class="rp-utama hover:underline">{{ $p->nama }}</a><p class="rp-sub">{{ $p->kabupaten }}</p></td>
                                <td class="whitespace-nowrap">{{ Fungsi::tanggal($sv->tanggal) }}<p class="rp-sub">{{ $sv->nama_petugas }}</p></td>
                                <td class="angka">{{ Fungsi::angka($p->nilai_pengajuan) }}</td>
                                <td class="angka">{{ $sv->nilai_rekomendasi ? Fungsi::angka($sv->nilai_rekomendasi) : '–' }}</td>
                                <td class="aksi">
                                    <div class="rp-aksi">
                                        <a href="{{ route('proposal.lihat', $p) }}" class="tautan text-xs">Lihat</a>
                                        @if ($ops)<span class="rp-pemisah">|</span><button type="button" class="tautan text-xs font-semibold" x-data x-on:click="$dispatch('buka-tinjau', {{ $p->id }})">Tinjau &amp; putuskan</button>@endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-10 text-center text-slate-500">Tidak ada proposal yang menunggu keputusan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{-- ================= POP-UP KEPUTUSAN ================= --}}
                @if ($ops)
                    @foreach ($menungguKeputusan as $p)
                        @php
                            $sv = $p->survei->first();
                            $buka = $idBuka === $p->id;
                            $nilaiAwal = $buka ? old('nilai_disetujui') : ($p->nilai_disetujui ?? $sv->nilai_rekomendasi ?? $p->nilai_pengajuan);
                        @endphp
                        <div x-data="{ buka: {{ $buka ? 'true' : 'false' }}, keputusan: {{ Js::from($buka ? old('keputusan', '') : '') }}, kirim: false }"
                             x-on:buka-tinjau.window="if ($event.detail === {{ $p->id }}) buka = true" x-on:keydown.escape.window="buka = false">
                            <div x-show="buka" x-cloak class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto p-4" style="background: rgba(15, 23, 42, .55)" x-on:click.self="buka = false">
                                <div class="w-full rounded-3xl bg-white shadow-2xl" style="max-width: 880px; margin: 2rem 0" role="dialog" aria-modal="true" aria-labelledby="judul-tinjau-{{ $p->id }}">
                                    <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                                        <div>
                                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tinjau proposal {{ $p->nomor }}</p>
                                            <h2 id="judul-tinjau-{{ $p->id }}" class="text-lg font-bold text-navy-800">{{ $p->nama }}</h2>
                                            <p class="text-sm text-slate-500">{{ $p->nama_usaha }} · {{ $p->kabupaten }}, {{ $p->provinsi }} · {{ $p->sektor }}</p>
                                        </div>
                                        <button type="button" x-on:click="buka = false" class="rounded-full text-slate-500 hover:bg-slate-100" style="padding: .5rem" aria-label="Tutup">✕</button>
                                    </div>
                                    <div class="grid gap-6 p-6 md:grid-cols-2">
                                        <div class="space-y-4 text-sm">
                                            <div class="rp-info">
                                                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Proposal</p>
                                                <dl class="space-y-1.5">
                                                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Tanggal terima</dt><dd>{{ Fungsi::tanggal($p->tanggal) }}</dd></div>
                                                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Jenis</dt><dd>{{ $p->jenis }}</dd></div>
                                                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Jumlah pengajuan</dt><dd class="font-semibold tabular-nums text-navy-800">{{ Fungsi::rupiah($p->nilai_pengajuan) }}</dd></div>
                                                </dl>
                                            </div>
                                            <div class="rp-info">
                                                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Hasil survei · {{ Fungsi::tanggal($sv->tanggal) }}</p>
                                                <dl class="space-y-1.5">
                                                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Petugas</dt><dd class="text-right">{{ $sv->nama_petugas }}</dd></div>
                                                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Mulai usaha</dt><dd>{{ $sv->mulai_usaha ? Fungsi::tanggal($sv->mulai_usaha) : '–' }}</dd></div>
                                                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Usulan pinjaman</dt><dd class="font-semibold tabular-nums text-navy-800">{{ $sv->nilai_rekomendasi ? Fungsi::rupiah($sv->nilai_rekomendasi) : '–' }}</dd></div>
                                                </dl>
                                                @if ($sv->catatan)<p class="mt-2 text-slate-600">{{ $sv->catatan }}</p>@endif
                                            </div>
                                        </div>
                                        <form method="POST" action="{{ route('proposal.keputusan.simpan', $p) }}" class="space-y-4" x-on:submit="kirim = true" data-tanpa-konfirmasi>
                                            @csrf
                                            <div>
                                                <span class="mb-1.5 block text-sm font-medium text-slate-700">Keputusan Manager <span class="text-inti-600">*</span></span>
                                                <div class="grid grid-cols-2 gap-3">
                                                    @foreach (['Diterima' => ['#E8F8EF', '#047857'], 'Ditolak' => ['#FDECEE', '#BE123C']] as $nilaiK => [$lt, $tk])
                                                        <label class="flex cursor-pointer items-center justify-center rounded-xl px-3 py-3 text-sm font-semibold transition"
                                                               :style="keputusan === '{{ $nilaiK }}' ? 'background:{{ $lt }};color:{{ $tk }};box-shadow:inset 0 0 0 2px {{ $tk }}' : 'background:#F8FAFC;color:#334155;box-shadow:inset 0 0 0 1px #CBD5E1'">
                                                            <input type="radio" name="keputusan" value="{{ $nilaiK }}" x-model="keputusan" required class="sr-only"> {{ $nilaiK }}
                                                        </label>
                                                    @endforeach
                                                </div>
                                                @if ($buka) @error('keputusan')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror @endif
                                            </div>
                                            <div>
                                                <label for="t-tgl-{{ $p->id }}" class="mb-1.5 block text-sm font-medium text-slate-700">Tanggal keputusan <span class="text-inti-600">*</span></label>
                                                <input id="t-tgl-{{ $p->id }}" name="tanggal_keputusan" type="date" required min="{{ $sv->tanggal->toDateString() }}" max="{{ now()->toDateString() }}"
                                                       value="{{ $buka ? old('tanggal_keputusan') : now()->toDateString() }}"
                                                       class="block min-h-11 w-full rounded-xl border-0 bg-isian px-3.5 text-sm shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-navy-600">
                                                <p class="mt-1.5 text-xs text-slate-500">Bisa diganti tanggal sebelumnya, minimal tanggal survei ({{ Fungsi::tanggal($sv->tanggal) }}).</p>
                                                @if ($buka) @error('tanggal_keputusan')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror @endif
                                            </div>
                                            <div x-show="keputusan === 'Diterima'" x-cloak>
                                                <label for="t-nilai-{{ $p->id }}" class="mb-1.5 block text-sm font-medium text-slate-700">Nilai yang disetujui <span class="text-inti-600">*</span></label>
                                                <div class="uang-bungkus relative"><span class="uang-rp">Rp</span>
                                                    <input id="t-nilai-{{ $p->id }}" name="nilai_disetujui" data-uang inputmode="numeric" autocomplete="off" x-bind:required="keputusan === 'Diterima'"
                                                           value="{{ is_numeric($nilaiAwal) ? Fungsi::angka($nilaiAwal) : $nilaiAwal }}"
                                                           class="block min-h-11 w-full rounded-xl border-0 bg-isian px-3.5 text-right text-sm tabular-nums shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-navy-600">
                                                </div>
                                                <p class="mt-1.5 text-xs text-slate-500">Maksimal {{ Fungsi::rupiah((string) config('tjsl.maks_pinjaman')) }}. Terisi dari usulan pinjaman survei; ubah sesuai keputusan.</p>
                                                @if ($buka) @error('nilai_disetujui')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror @endif
                                            </div>
                                            <div>
                                                <label for="t-cat-{{ $p->id }}" class="mb-1.5 block text-sm font-medium text-slate-700">Catatan keputusan <span x-show="keputusan === 'Ditolak'" class="text-inti-600">*</span></label>
                                                <textarea id="t-cat-{{ $p->id }}" name="catatan_kelayakan" rows="3" x-bind:required="keputusan === 'Ditolak'"
                                                          class="block w-full rounded-xl border-0 bg-isian px-3.5 py-2.5 text-sm shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-navy-600">{{ $buka ? old('catatan_kelayakan') : $p->catatan_kelayakan }}</textarea>
                                                <p class="mt-1.5 text-xs text-slate-500">Wajib diisi bila ditolak (alasan penolakan).</p>
                                                @if ($buka) @error('catatan_kelayakan')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror @endif
                                            </div>
                                            <div class="flex justify-end gap-3 pt-2">
                                                <x-tombol type="button" varian="sekunder" x-on:click="buka = false">Batal</x-tombol>
                                                <x-tombol type="submit" ikon="centang" x-bind:disabled="kirim || ! keputusan">Simpan keputusan</x-tombol>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif
        @else
            <div class="overflow-x-auto">
                <table class="tabel">
                    <thead><tr><th>Tanggal survei</th><th>No. proposal</th><th>Pemohon</th><th>Wilayah</th><th class="angka">Usulan pinjaman</th><th>Status</th><th class="aksi">Aksi</th></tr></thead>
                    <tbody>
                    @forelse ($daftarSurvei as $s)
                        @php $lbl = \App\Http\Controllers\ProposalController::label($s->proposal->status); @endphp
                        <tr>
                            <td class="whitespace-nowrap">{{ Fungsi::tanggal($s->tanggal) }}</td>
                            <td><a href="{{ route('proposal.lihat', $s->proposal) }}" class="tautan font-mono text-xs">{{ $s->proposal->nomor }}</a></td>
                            <td style="min-width: 160px"><a href="{{ route('proposal.lihat', $s->proposal) }}" class="rp-utama hover:underline">{{ $s->proposal->nama }}</a></td>
                            <td>{{ $s->proposal->kabupaten }}<p class="rp-sub">{{ $s->proposal->provinsi }}</p></td>
                            <td class="angka">{{ $s->nilai_rekomendasi ? Fungsi::angka($s->nilai_rekomendasi) : '–' }}</td>
                            <td><x-status :nilai="$lbl === 'Menunggu Survei' ? 'Menunggu' : $lbl">{{ $lbl === 'Menunggu Survei' ? 'Menunggu keputusan' : $lbl }}</x-status></td>
                            <td class="aksi"><a href="{{ route('proposal.lihat', $s->proposal) }}" class="tautan text-xs">Lihat</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-slate-500">Belum ada survei.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4">{{ $daftarSurvei->links() }}</div>
        @endif
    </x-kartu>
    @endif
</x-layouts.app>
