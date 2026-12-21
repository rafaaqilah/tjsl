@php
    use App\Http\Controllers\CicilanController;
    use App\Support\Fungsi;

    // Warna lencana kolektibilitas: [latar, teks, garis]
    $warnaKol = [
        'Lancar' => ['#ECFDF5', '#047857', '#A7F3D0'], 'Kurang Lancar' => ['#FFFBEB', '#B45309', '#FDE68A'],
        'Diragukan' => ['#FFF7ED', '#C2410C', '#FED7AA'], 'Macet' => ['#FEF2F2', '#B91C1C', '#FECACA'],
        'Lunas' => ['#F5F3FF', '#6D28D9', '#DDD6FE'], 'Belum Disalurkan' => ['#F1F5F9', '#475569', '#E2E8F0'],
    ];
    $lencana = function (string $nilai) use ($warnaKol) {
        [$l, $t, $g] = $warnaKol[$nilai] ?? ['#F1F5F9', '#475569', '#E2E8F0'];

        return '<span class="ec-lencana" style="background:'.$l.';color:'.$t.';box-shadow:inset 0 0 0 1px '.$g.'">'.e($nilai).'</span>';
    };
    $angkaTanda = fn (int $sen) => ($sen < 0 ? '−' : '').Fungsi::angka(abs($sen));
@endphp
<x-layouts.app judul="Entry Cicilan" subjudul="Uang masuk dari Mitra Binaan langsung menjadi jurnal angsuran dan masuk kartu piutang">
    <div class="ec-tumpuk">
    @if ($halaman === 'daftar')
        @php
            $bolehEntry = auth()->user()->punyaPeran('Staf Operasional', 'Staf Akuntansi');
            $ringkas = [
                ['Transaksi', number_format($daftarCicilan->reject(fn ($c) => $c['jurnal']->bayar === 'Pembalik')->count(), 0, ',', '.'), Fungsi::tanggal($dari).' s.d. '.Fungsi::tanggal($sampai), '#1B2A6B', '#FFFFFF', '#E2E8F0'],
                ['Total diterima', Fungsi::rupiah($daftarCicilan->sum('jumlah')), 'Nilai bersih setelah koreksi', '#047857', '#F0FDF4', '#BBF7D0'],
                ['Pokok', Fungsi::rupiah($daftarCicilan->sum('pokok')), 'Pengembalian pinjaman', '#1B2A6B', '#FFFFFF', '#E2E8F0'],
                ['Jasa', Fungsi::rupiah($daftarCicilan->sum('jasa')), 'Jasa administrasi pinjaman', '#1B2A6B', '#FFFFFF', '#E2E8F0'],
            ];
        @endphp

        {{-- Tombol utama --}}
        @if ($bolehEntry)
            <div class="ec-ajakan">
                <div>
                    <p class="ec-ajakan-judul">Catat pembayaran cicilan</p>
                    <p class="ec-ajakan-ket">Cari mitra, isi jumlah dibayar, pembagian pokok dan jasa dihitung otomatis.</p>
                </div>
                <x-tombol :href="route('cicilan.tambah')" ikon="tambah">Entry cicilan</x-tombol>
            </div>
        @endif

        <div class="ec-ringkas">
            @foreach ($ringkas as [$lbl, $nilai, $ket, $warna, $latar, $garis])
                <div class="rp-kartu-ringkas" style="background: {{ $latar }}; box-shadow: inset 0 0 0 1px {{ $garis }}">
                    <p class="rp-kr-label" style="color: {{ $warna }}">{{ $lbl }}</p>
                    <p class="rp-kr-nilai" style="color: {{ $warna }}">{{ $nilai }}</p>
                    <p class="rp-kr-ket">{{ $ket }}</p>
                </div>
            @endforeach
        </div>
    @else
        <div class="flex flex-wrap items-center gap-3">
            <x-tombol :href="route('cicilan')" varian="sekunder" ikon="kembali">Kembali ke daftar cicilan</x-tombol>
        </div>

        {{-- ============ Cari mitra ============ --}}
        <x-kartu judul="Cari Mitra Binaan">
            <div class="ec-cari" x-data="cariMitra({{ Js::from(route('cicilan.cari')) }})" x-on:click.outside="buka = false">
                <svg class="ec-cari-ikon" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                <label for="f-cari-mitra" class="sr-only">No kontrak atau nama</label>
                <input id="f-cari-mitra" type="search" autocomplete="off" class="ec-isian" placeholder="Ketik no kontrak atau nama Mitra Binaan"
                       value="{{ $kontrak ? $kontrak->no_kontrak.' · '.$kontrak->nama_mitra : '' }}"
                       x-model="q" x-on:input.debounce.250ms="cari()" x-on:focus="if (q && hasil.length) buka = true"
                       x-on:keydown.arrow-down.prevent="gerak(1)" x-on:keydown.arrow-up.prevent="gerak(-1)"
                       x-on:keydown.enter.prevent="pilih(hasil[aktif])" x-on:keydown.escape="buka = false"
                       role="combobox" aria-autocomplete="list" aria-controls="daftar-mitra" x-bind:aria-expanded="buka">
                <div id="daftar-mitra" class="ec-saran" x-show="buka" x-cloak role="listbox">
                    <template x-for="(m, i) in hasil" :key="m.no_kontrak">
                        <button type="button" role="option" x-bind:class="{ aktif: i === aktif }" x-on:mouseenter="aktif = i" x-on:click="pilih(m)">
                            <span class="min-w-0">
                                <span class="ec-nk" x-text="m.no_kontrak"></span>
                                <span class="ml-2 text-sm font-semibold text-navy-800" x-text="m.nama"></span>
                                <span class="block text-xs text-slate-500" x-text="m.lokasi || '–'"></span>
                            </span>
                            <span class="ec-lencana" x-bind:style="warna(m.kolektibilitas)" x-text="m.kolektibilitas"></span>
                        </button>
                    </template>
                    <p class="ec-kosong" x-show="!memuat && hasil.length === 0">Mitra Binaan tidak ditemukan.</p>
                    <p class="ec-kosong" x-show="memuat">Mencari…</p>
                </div>
            </div>
        </x-kartu>

        @if ($kontrak)
            @php
                $p = $posisi;
                $jaminan = $kontrak->jaminan->map(fn ($j) => trim($j->jenis.' '.($j->nomor_dokumen ?? '')).($j->tanggal_kembali ? ' (sudah dikembalikan)' : ''))->filter()->values();
                $bolehKonfirmasi = auth()->user()->punyaPeran('Staf Operasional');
                $awal = [
                    'tanggal' => old('tanggal', now()->toDateString()),
                    'no' => old('no_angsuran', $noBerikutnya),
                    'jumlah' => old('jumlah', ''),
                    'manual' => (bool) old('manual'),
                    'pokok' => old('pokok', ''),
                    'jasa' => old('jasa', ''),
                    'bayar' => old('bayar', 'Angsuran'),
                    'pb' => old('pb', 'BRI'),
                    'referensi' => old('no_referensi', ''),
                    'keterangan' => old('keterangan', ''),
                    'idKoreksi' => old('id_koreksi', ''),
                    'alasan' => old('alasan', ''),
                    'idKonfirmasi' => old('id_konfirmasi', ''),
                ];
            @endphp

            {{-- ============ Data kontrak ============ --}}
            <x-kartu rapat :judul="$kontrak->no_kontrak.' · '.$kontrak->nama_mitra">
                <x-slot:aksi>
                    {!! $lencana($p['kolektibilitas']) !!}
                    <x-tombol :href="route('kartu-piutang', ['kontrak' => $kontrak->no_kontrak])" varian="sekunder" kecil ikon="kontrak">Kartu piutang</x-tombol>
                </x-slot:aksi>
                <div class="ec-header">
                    <dl class="ec-dl">
                        <div><dt>Pemilik</dt><dd>{{ $kontrak->nama_mitra }}@if ($kontrak->nama_usaha)<span class="block text-xs text-slate-500">{{ $kontrak->nama_usaha }}</span>@endif</dd></div>
                        <div><dt>Alamat</dt><dd>{{ $kontrak->alamat ?: '–' }}@if ($kontrak->alamat_usaha && $kontrak->alamat_usaha !== $kontrak->alamat)<span class="block text-xs text-slate-500">Usaha: {{ $kontrak->alamat_usaha }}</span>@endif</dd></div>
                        <div><dt>Telp</dt><dd>{{ $kontrak->no_telp ?: '–' }}</dd></div>
                        <div><dt>Jaminan</dt><dd>{{ $jaminan->isNotEmpty() ? $jaminan->implode(', ') : '–' }}</dd></div>
                    </dl>
                    <dl class="ec-dl">
                        <div><dt>Pinjaman</dt><dd class="tabular-nums">{{ Fungsi::rupiah($kontrak->pinjaman) }}</dd></div>
                        <div><dt>Jasa</dt><dd class="tabular-nums">{{ Fungsi::rupiah($kontrak->jasa) }}</dd></div>
                        <div><dt>% Jasa</dt><dd>{{ CicilanController::persen($kontrak->persen_jasa) }}% efektif/tahun</dd></div>
                        <div><dt>Cicilan/Bulan</dt><dd class="tabular-nums">{{ Fungsi::rupiah($kontrak->angsuran_bulanan) }}</dd></div>
                        <div><dt>Mulai Cicil</dt><dd>{{ $kontrak->mulai_cicil ? Fungsi::tanggal($kontrak->mulai_cicil) : '–' }}</dd></div>
                        <div><dt>Jatuh Tempo</dt><dd>{{ $jatuhTempo ? Fungsi::tanggal($jatuhTempo) : '–' }}</dd></div>
                        <div><dt>Lama</dt><dd>{{ $kontrak->lama_bulan }} bulan</dd></div>
                    </dl>
                </div>
                <div class="ec-status">
                    <div><p>Saldo pokok</p><p>{{ Fungsi::rupiah($p['saldo_pokok']) }}</p></div>
                    <div><p>Saldo jasa</p><p>{{ Fungsi::rupiah($p['saldo_jasa']) }}</p></div>
                    <div><p>Tunggakan</p><p @if ($p['tunggakan'] > 0) style="color:#B91C1C" @endif>{{ Fungsi::rupiah($p['tunggakan']) }}</p></div>
                    <div>
                        <p>Angsuran berikutnya</p>
                        @if ($berikutnya)
                            <p>Ke-{{ $berikutnya['ke'] }} · {{ Fungsi::rupiah($berikutnya['sisa']) }}</p>
                            <p style="font-size:.75rem;font-weight:500;color:#64748B">Jatuh tempo {{ Fungsi::tanggal($berikutnya['jatuh_tempo']) }}</p>
                        @else
                            <p>–</p>
                        @endif
                    </div>
                </div>
            </x-kartu>

            <div x-data="entryCicilan({
                    rincian: {{ Js::from(route('cicilan.rincian')) }},
                    kontrak: {{ Js::from($kontrak->no_kontrak) }},
                    awal: {{ Js::from($awal) }},
                    noBerikutnya: {{ (int) $noBerikutnya }},
                    koreksi: {{ Js::from($bisaDikoreksi) }},
                    akunPb: {{ Js::from($akunPb) }},
                    akunBagian: {{ Js::from($akunBagian) }},
                    disalurkan: {{ $p['disalurkan'] ? 'true' : 'false' }},
                 })" x-init="mulai()">

                {{-- Konfirmasi pembayaran dari Portal Mitra yang belum dicatat --}}
                @foreach ($konfirmasi as $kf)
                    <div class="ec-banner" style="margin-bottom: 16px">
                        <p>
                            <strong>Ada konfirmasi pembayaran dari mitra:</strong>
                            {{ Fungsi::rupiah($kf->jumlah) }}, tanggal {{ Fungsi::tanggal($kf->tanggal_bayar) }}@if ($kf->angsuran_ke), angsuran ke-{{ $kf->angsuran_ke }}@endif.
                            @if ($kf->file_bukti)<a href="{{ route('verifikasi.bukti', $kf) }}" target="_blank" rel="noopener" class="tautan">Lihat bukti</a>@endif
                        </p>
                        @if ($bolehKonfirmasi)
                            <x-tombol type="button" varian="sekunder" kecil ikon="centang"
                                      x-on:click="pakaiKonfirmasi({{ Js::from(['id' => $kf->id, 'tanggal' => $kf->tanggal_bayar->toDateString(), 'jumlah' => Fungsi::angka(Fungsi::sen($kf->jumlah)), 'ke' => $kf->angsuran_ke]) }})">Gunakan data ini</x-tombol>
                        @endif
                    </div>
                @endforeach

                {{-- ============ Entry ============ --}}
                <div class="ec-entry">
                    <x-kartu judul="Entry cicilan">
                        @if (! $p['disalurkan'])
                            <p class="rp-kotak-info" style="color:#B91C1C">Kontrak ini belum disalurkan, cicilan belum bisa dicatat.</p>
                        @else
                        <form method="POST" action="{{ route('cicilan.simpan') }}" class="space-y-5"
                              x-bind:data-judul="bayar === 'Koreksi' ? 'Simpan koreksi cicilan?' : 'Simpan cicilan?'"
                              x-bind:data-konfirmasi="pesanKonfirmasi()"
                              x-on:submit="kirim = true">
                            @csrf
                            <input type="hidden" name="token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                            <input type="hidden" name="no_kontrak" value="{{ $kontrak->no_kontrak }}">
                            <input type="hidden" name="id_konfirmasi" x-bind:value="idKonfirmasi">
                            @error('no_kontrak')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                            @error('id_konfirmasi')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror

                            <p x-show="idKonfirmasi" x-cloak class="rp-kotak-info text-sm">
                                Memakai data konfirmasi pembayaran mitra. Saat disimpan, konfirmasi ikut tercatat sebagai Diterima.
                                <button type="button" class="tautan" x-on:click="idKonfirmasi = ''">Batalkan</button>
                            </p>

                            <div class="ec-baris tiga">
                                <div>
                                    <label for="f-tanggal" class="ec-label">Tanggal <span class="wajib">*</span></label>
                                    <input id="f-tanggal" type="date" name="tanggal" class="ec-isian" required max="{{ now()->toDateString() }}"
                                           x-model="tanggal" x-on:change="periksa()" @error('tanggal') aria-invalid="true" @enderror>
                                    @error('tanggal')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="f-no" class="ec-label">No (angsuran ke) <span class="wajib">*</span></label>
                                    <input id="f-no" type="number" name="no_angsuran" class="ec-isian angka" required min="1" max="{{ max(1, (int) $kontrak->lama_bulan) }}"
                                           x-model="no" @error('no_angsuran') aria-invalid="true" @enderror>
                                    @error('no_angsuran')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <span class="ec-label">Bayar <span class="wajib">*</span></span>
                                    <div class="ec-seg" role="radiogroup" aria-label="Jenis bayar">
                                        <label><input type="radio" name="bayar" value="Angsuran" x-model="bayar" x-on:change="gantiBayar()"><span>Angsuran</span></label>
                                        <label><input type="radio" name="bayar" value="Koreksi" x-model="bayar" x-on:change="gantiBayar()" @disabled(count($bisaDikoreksi) === 0)><span>Koreksi</span></label>
                                    </div>
                                    @error('bayar')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                                </div>
                            </div>

                            {{-- Koreksi: pilih cicilan lama dan alasan --}}
                            <div class="ec-koreksi space-y-4" x-show="bayar === 'Koreksi'" x-cloak>
                                <div>
                                    <label for="f-koreksi" class="ec-label">Cicilan yang dikoreksi <span class="wajib">*</span></label>
                                    <select id="f-koreksi" name="id_koreksi" class="ec-isian" x-model="idKoreksi" x-on:change="pilihKoreksi()"
                                            x-bind:disabled="bayar !== 'Koreksi'" x-bind:required="bayar === 'Koreksi'" @error('id_koreksi') aria-invalid="true" @enderror>
                                        <option value="">— Pilih cicilan —</option>
                                        @foreach ($bisaDikoreksi as $c)<option value="{{ $c['id'] }}">{{ $c['label'] }}</option>@endforeach
                                    </select>
                                    @error('id_koreksi')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="f-alasan" class="ec-label">Alasan koreksi <span class="wajib">*</span></label>
                                    <textarea id="f-alasan" name="alasan" class="ec-isian" maxlength="200" x-model="alasan"
                                              x-bind:disabled="bayar !== 'Koreksi'" x-bind:required="bayar === 'Koreksi'" @error('alasan') aria-invalid="true" @enderror></textarea>
                                    @error('alasan')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <div>
                                <label for="f-jumlah" class="ec-label">Jumlah dibayar <span class="wajib">*</span></label>
                                <input id="f-jumlah" name="jumlah" class="ec-isian angka besar" inputmode="numeric" autocomplete="off" required placeholder="0"
                                       x-model="jumlah" x-on:input="jumlah = rapikan(jumlah)" x-on:input.debounce.400ms="periksa()" @error('jumlah') aria-invalid="true" @enderror>
                                @error('jumlah')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                            </div>

                            <div class="ec-baris tiga">
                                <div>
                                    <label for="f-pokok" class="ec-label">Pokok</label>
                                    <input id="f-pokok" name="pokok" class="ec-isian angka" inputmode="numeric" autocomplete="off"
                                           x-model="pokok" x-bind:readonly="!manual" x-on:input="pokok = rapikan(pokok)" @error('pokok') aria-invalid="true" @enderror>
                                    @error('pokok')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="f-jasa" class="ec-label">Jasa</label>
                                    <input id="f-jasa" name="jasa" class="ec-isian angka" inputmode="numeric" autocomplete="off"
                                           x-model="jasa" x-bind:readonly="!manual" x-on:input="jasa = rapikan(jasa)" @error('jasa') aria-invalid="true" @enderror>
                                    @error('jasa')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="f-total" class="ec-label">Jumlah (pokok + jasa)</label>
                                    <input id="f-total" class="ec-isian angka" readonly tabindex="-1" x-bind:value="format(nPokok() + nJasa())">
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                                <label class="flex items-center gap-2 font-medium text-slate-700">
                                    <input type="checkbox" name="manual" value="1" x-model="manual" x-on:change="gantiManual()" class="h-5 w-5 rounded border-slate-300"> Atur pokok dan jasa sendiri
                                </label>
                                <p x-show="lebih() > 0" x-cloak class="text-slate-600">Kelebihan bayar: <strong class="tabular-nums" x-text="'Rp' + format(lebih())"></strong></p>
                                <p x-show="lebih() < 0" x-cloak style="color:#B91C1C">Pokok + jasa melebihi jumlah dibayar.</p>
                            </div>

                            <div class="ec-baris dua">
                                <div>
                                    <span class="ec-label">PB (penerimaan) <span class="wajib">*</span></span>
                                    <div class="ec-seg" role="radiogroup" aria-label="Penerimaan">
                                        @foreach (array_keys(CicilanController::PB) as $pb)
                                            <label><input type="radio" name="pb" value="{{ $pb }}" x-model="pb"><span>{{ $pb }}</span></label>
                                        @endforeach
                                    </div>
                                    @error('pb')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="f-ref" class="ec-label">No. referensi/mutasi bank <span class="wajib" x-show="pb !== 'Kas'">*</span></label>
                                    <input id="f-ref" name="no_referensi" class="ec-isian" maxlength="60" autocomplete="off"
                                           x-model="referensi" x-bind:required="pb !== 'Kas'" x-bind:placeholder="pb === 'Kas' ? 'Opsional' : ''" @error('no_referensi') aria-invalid="true" @enderror>
                                    @error('no_referensi')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <div>
                                <label for="f-ket" class="ec-label">Keterangan</label>
                                <input id="f-ket" name="keterangan" class="ec-isian" maxlength="255" placeholder="Opsional" x-model="keterangan" @error('keterangan') aria-invalid="true" @enderror>
                                @error('keterangan')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                            </div>

                            <div class="ec-kaki">
                                <x-tombol type="button" varian="sekunder" x-on:click="batal()">Batal</x-tombol>
                                <x-tombol type="submit" ikon="centang" x-bind:disabled="kirim || !siap()">
                                    <span x-text="kirim ? 'Menyimpan…' : 'Simpan Data'">Simpan Data</span>
                                </x-tombol>
                            </div>
                        </form>
                        @endif
                    </x-kartu>

                    {{-- ============ Pratinjau ============ --}}
                    <aside>
                        <x-kartu judul="Pratinjau">
                            <div x-show="!(nJumlah() > 0)" class="text-sm text-slate-500">Isi jumlah dibayar untuk melihat pembagian dan jurnal.</div>
                            <div x-show="nJumlah() > 0" x-cloak class="space-y-5">
                                <div class="ec-bagi">
                                    <div><p>Jasa</p><p x-text="format(nJasa())"></p></div>
                                    <div><p>Pokok</p><p x-text="format(nPokok())"></p></div>
                                    <div><p>Lebih bayar</p><p x-text="format(Math.max(0, lebih()))"></p></div>
                                </div>

                                <template x-if="bayar === 'Koreksi' && lama()">
                                    <div>
                                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide" style="color:#B91C1C">Jurnal pembalik <span x-text="lama().no_bukti"></span></p>
                                        <table class="ec-jurnal">
                                            <thead><tr><th>Akun</th><th class="angka">Debet</th><th class="angka">Kredit</th></tr></thead>
                                            <tbody>
                                                <template x-for="(b, i) in lama().baris" :key="i">
                                                    <tr><td x-bind:class="{ kredit: b.kredit > 0 }" x-text="b.akun"></td><td class="angka" x-text="b.debet ? format(b.debet) : ''"></td><td class="angka" x-text="b.kredit ? format(b.kredit) : ''"></td></tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>
                                </template>

                                <div>
                                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500" x-text="bayar === 'Koreksi' ? 'Jurnal koreksi (cicilan yang benar)' : 'Jurnal yang dibuat'"></p>
                                    <table class="ec-jurnal">
                                        <thead><tr><th>Akun</th><th class="angka">Debet</th><th class="angka">Kredit</th></tr></thead>
                                        <tbody>
                                            <template x-for="(b, i) in barisBaru()" :key="i">
                                                <tr><td x-bind:class="{ kredit: b.kredit > 0 }" x-text="b.akun"></td><td class="angka" x-text="b.debet ? format(b.debet) : ''"></td><td class="angka" x-text="b.kredit ? format(b.kredit) : ''"></td></tr>
                                            </template>
                                        </tbody>
                                        <tfoot><tr><td>Jumlah</td><td class="angka" x-text="format(nJumlah())"></td><td class="angka" x-text="format(nPokok() + nJasa() + Math.max(0, lebih()))"></td></tr></tfoot>
                                    </table>
                                </div>
                            </div>
                        </x-kartu>
                    </aside>
                </div>
            </div>

            {{-- ============ Tabel hasil ============ --}}
            <x-kartu rapat judul="Cicilan tercatat" id="hasil-cicilan">
                <div class="overflow-x-auto">
                    <table class="tabel">
                        <thead><tr><th>No</th><th>Tanggal</th><th class="angka">Pokok</th><th class="angka">Jasa</th><th class="angka">Jumlah</th><th>PB</th><th>Keterangan</th></tr></thead>
                        <tbody>
                            @forelse ($riwayat as $r)
                                @php $j = $r['jurnal']; @endphp
                                <tr @class(['ec-sorot' => in_array($j->id, $sorot, true), 'ec-batal' => $r['sudah_dikoreksi']]) @if ($j->id === ($sorot[array_key_last($sorot)] ?? null)) x-data x-init="$el.scrollIntoView({ block: 'center' })" @endif>
                                    <td class="tabular-nums">{{ $loop->iteration }}</td>
                                    <td class="whitespace-nowrap">{{ Fungsi::tanggal($j->tanggal) }}</td>
                                    <td class="angka"><span class="ec-coret">{{ $angkaTanda($r['pokok']) }}</span></td>
                                    <td class="angka"><span class="ec-coret">{{ $angkaTanda($r['jasa']) }}</span></td>
                                    <td class="angka font-semibold"><span class="ec-coret">{{ $angkaTanda($r['jumlah']) }}</span></td>
                                    <td>{{ $r['pb'] }}</td>
                                    <td class="text-sm">
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if ($r['bayar'] !== 'Angsuran')
                                                <span class="ec-lencana" style="background:#FEF2F2;color:#B91C1C;box-shadow:inset 0 0 0 1px #FECACA">Koreksi</span>
                                            @endif
                                            @if ($r['sudah_dikoreksi'])
                                                <span class="ec-lencana" style="background:#F1F5F9;color:#475569;box-shadow:inset 0 0 0 1px #E2E8F0">Dikoreksi</span>
                                            @endif
                                            <span class="font-mono text-xs text-slate-500">{{ $j->no_bukti }}</span>
                                        </div>
                                        <p>{{ $j->keterangan }}</p>
                                        @if ($j->no_angsuran || $r['no_referensi'] || $r['lebih'] || $j->pembuat)
                                            <p class="text-xs text-slate-500">
                                                {{ collect([
                                                    $j->no_angsuran ? 'Angsuran ke-'.$j->no_angsuran : null,
                                                    $r['no_referensi'] ? 'Ref. '.$r['no_referensi'] : null,
                                                    $r['lebih'] ? 'lebih bayar '.$angkaTanda($r['lebih']) : null,
                                                    $j->pembuat ? 'dicatat '.$j->pembuat->nama : null,
                                                ])->filter()->implode(' · ') }}
                                            </p>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="py-10 text-center text-slate-500">Belum ada cicilan untuk kontrak ini.</td></tr>
                            @endforelse
                        </tbody>
                        @if ($riwayat->isNotEmpty())
                            <tfoot class="bg-slate-50 font-semibold">
                                <tr>
                                    <td colspan="2" class="px-3 py-2.5">Jumlah bersih</td>
                                    <td class="angka px-3">{{ $angkaTanda($riwayat->sum('pokok')) }}</td>
                                    <td class="angka px-3">{{ $angkaTanda($riwayat->sum('jasa')) }}</td>
                                    <td class="angka px-3">{{ $angkaTanda($riwayat->sum('jumlah')) }}</td>
                                    <td colspan="2"></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </x-kartu>
        @elseif ($konfirmasiMenunggu->isNotEmpty())
            {{-- Pilihan cepat: mitra yang mengirim konfirmasi pembayaran --}}
            <x-kartu rapat judul="Konfirmasi pembayaran menunggu dicatat">
                <div class="overflow-x-auto">
                    <table class="tabel">
                        <thead><tr><th>NK</th><th>Nama</th><th>Tanggal bayar</th><th class="angka">Jumlah</th><th class="aksi">Aksi</th></tr></thead>
                        <tbody>
                            @foreach ($konfirmasiMenunggu as $m)
                                <tr>
                                    <td class="whitespace-nowrap font-mono text-sm font-semibold">{{ $m['kontrak']->no_kontrak }}</td>
                                    <td>{{ $m['kontrak']->nama_mitra }}<p class="text-xs text-slate-500">{{ $m['kontrak']->kabupaten }}</p></td>
                                    <td class="whitespace-nowrap">{{ Fungsi::tanggal($m['tanggal']) }}@if ($m['banyak'] > 1)<p class="text-xs text-slate-500">{{ $m['banyak'] }} konfirmasi</p>@endif</td>
                                    <td class="angka font-semibold">{{ Fungsi::angka($m['jumlah']) }}</td>
                                    <td class="aksi"><x-tombol :href="route('cicilan.tambah', ['kontrak' => $m['kontrak']->no_kontrak])" kecil ikon="uang">Entry cicilan</x-tombol></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-kartu>
        @endif
    @endif

        @if ($halaman === 'daftar')
            {{-- Daftar cicilan tercatat per periode --}}
            <x-kartu rapat judul="Cicilan tercatat" :keterangan="Fungsi::tanggal($dari).' s.d. '.Fungsi::tanggal($sampai)">
                <form method="GET" class="rp-filter border-b border-slate-100 px-6 py-4">
                    <x-field name="dari" label="Dari" jenis="date" :value="$dari" />
                    <x-field name="sampai" label="Sampai" jenis="date" :value="$sampai" />
                    <x-field name="cari" label="No kontrak / nama" :value="$cari" class="w-56" />
                    <x-tombol-filter />
                    <div class="ml-auto"><x-tombol :href="request()->fullUrlWithQuery(['unduh' => 'excel'])" varian="sukses" ikon="unduh">Excel</x-tombol></div>
                </form>
                <div class="overflow-x-auto">
                    <table class="tabel">
                        <thead><tr><th>No</th><th>Tanggal</th><th>No bukti</th><th>NK</th><th>Nama</th><th class="angka">Pokok</th><th class="angka">Jasa</th><th class="angka">Jumlah</th><th>PB</th><th>Keterangan</th></tr></thead>
                        <tbody>
                            @forelse ($daftarCicilan as $c)
                                @php $j = $c['jurnal']; @endphp
                                <tr>
                                    <td class="tabular-nums">{{ $loop->iteration }}</td>
                                    <td class="whitespace-nowrap">{{ Fungsi::tanggal($j->tanggal) }}</td>
                                    <td class="whitespace-nowrap font-mono text-xs">{{ $j->no_bukti }}</td>
                                    <td class="whitespace-nowrap"><a href="{{ route('cicilan.tambah', ['kontrak' => $j->no_kontrak]) }}" class="tautan" title="Entry cicilan {{ $j->no_kontrak }}">{{ $j->no_kontrak }}</a></td>
                                    <td>{{ $j->kontrak?->nama_mitra ?? '–' }}<p class="text-xs text-slate-500">{{ $j->kontrak?->kabupaten }}</p></td>
                                    <td class="angka">{{ $angkaTanda($c['pokok']) }}</td>
                                    <td class="angka">{{ $angkaTanda($c['jasa']) }}</td>
                                    <td class="angka font-semibold">{{ $angkaTanda($c['jumlah']) }}</td>
                                    <td>{{ $c['pb'] }}</td>
                                    <td class="text-sm">
                                        @if ($j->jenisBayar() !== 'Angsuran')<span class="ec-lencana" style="background:#FEF2F2;color:#B91C1C;box-shadow:inset 0 0 0 1px #FECACA">Koreksi</span>@endif
                                        {{ $j->keterangan }}
                                        @if ($j->no_angsuran)<p class="text-xs text-slate-500">Angsuran ke-{{ $j->no_angsuran }}</p>@endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="10" class="py-10 text-center text-slate-500">Belum ada cicilan pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                        @if ($daftarCicilan->isNotEmpty())
                            <tfoot class="bg-slate-50 font-semibold">
                                <tr><td colspan="5" class="px-3 py-2.5">Jumlah ({{ $daftarCicilan->count() }} transaksi)</td>
                                    <td class="angka px-3">{{ $angkaTanda($daftarCicilan->sum('pokok')) }}</td>
                                    <td class="angka px-3">{{ $angkaTanda($daftarCicilan->sum('jasa')) }}</td>
                                    <td class="angka px-3">{{ $angkaTanda($daftarCicilan->sum('jumlah')) }}</td><td colspan="2"></td></tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </x-kartu>
        @endif
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            const warnaKol = @json($warnaKol);
            const angka = (t) => window.keAngka ? window.keAngka(t) : (Number(String(t ?? '').replace(/\./g, '').replace(',', '.')) || 0);
            const format = (n) => Math.round(Number(n) || 0).toLocaleString('id-ID');

            // Langkah 1: cari mitra (autocomplete)
            Alpine.data('cariMitra', (alamat) => ({
                q: document.getElementById('f-cari-mitra')?.value ?? '', hasil: [], buka: false, aktif: 0, memuat: false, urut: 0,
                cari() {
                    const kata = this.q.trim();
                    if (kata.length < 1) { this.hasil = []; this.buka = false; return; }
                    const ke = ++this.urut;
                    this.memuat = true; this.buka = true;
                    fetch(alamat + '?' + new URLSearchParams({ q: kata }), { headers: { Accept: 'application/json' } })
                        .then((r) => (r.ok ? r.json() : []))
                        .then((d) => { if (ke === this.urut) { this.hasil = d; this.aktif = 0; } })
                        .catch(() => { this.hasil = []; })
                        .finally(() => { if (ke === this.urut) this.memuat = false; });
                },
                gerak(arah) { if (this.hasil.length) { this.buka = true; this.aktif = (this.aktif + arah + this.hasil.length) % this.hasil.length; } },
                pilih(m) { if (m) window.location.href = m.url; },
                warna(k) { const [l, t, g] = warnaKol[k] ?? ['#F1F5F9', '#475569', '#E2E8F0']; return `background:${l};color:${t};box-shadow:inset 0 0 0 1px ${g}`; },
            }));

            // Langkah 3: form entry + pratinjau
            Alpine.data('entryCicilan', (cfg) => ({
                ...cfg.awal, info: null, kirim: false,
                format,
                mulai() {
                    this.jumlah = this.rapikan(this.jumlah);
                    this.pokok = this.rapikan(this.pokok);
                    this.jasa = this.rapikan(this.jasa);
                    this.periksa();
                },
                rapikan(t) { const n = angka(t); return n > 0 ? format(n) : (String(t ?? '').trim() === '' ? '' : '0'); },
                nJumlah() { return angka(this.jumlah); },
                nPokok() { return angka(this.pokok); },
                nJasa() { return angka(this.jasa); },
                lebih() { return this.nJumlah() - this.nPokok() - this.nJasa(); },
                lama() { return cfg.koreksi.find((c) => String(c.id) === String(this.idKoreksi)) ?? null; },
                siap() {
                    if (!cfg.disalurkan || !(this.nJumlah() > 0) || this.lebih() < 0) return false;
                    if (!this.manual && !this.info?.nilai) return false;
                    if (this.bayar === 'Koreksi' && !this.lama()) return false;
                    return true;
                },
                // Pembagian otomatis dari server (logika yang sama dengan saat menyimpan)
                periksa() {
                    if (!this.tanggal) return;
                    const q = new URLSearchParams({ no_kontrak: cfg.kontrak, tanggal: this.tanggal, jumlah: String(this.nJumlah()) });
                    if (this.bayar === 'Koreksi' && this.idKoreksi) q.set('kecuali', this.idKoreksi);
                    fetch(cfg.rincian + '?' + q, { headers: { Accept: 'application/json' } })
                        .then((r) => (r.ok ? r.json() : null))
                        .then((d) => {
                            this.info = d;
                            if (!this.manual) {
                                this.pokok = d?.nilai ? format(d.nilai.pokok) : '';
                                this.jasa = d?.nilai ? format(d.nilai.jasa) : '';
                            }
                        })
                        .catch(() => { this.info = null; });
                },
                gantiManual() { if (!this.manual) this.periksa(); },
                gantiBayar() {
                    if (this.bayar === 'Koreksi') { this.idKonfirmasi = ''; } else { this.idKoreksi = ''; this.alasan = ''; }
                    this.periksa();
                },
                pilihKoreksi() {
                    const c = this.lama();
                    if (c) {
                        this.tanggal = c.tanggal;
                        this.no = c.no_angsuran ?? this.no;
                        this.jumlah = c.jumlah;
                        this.pb = c.pb;
                        this.referensi = c.no_referensi ?? '';
                    }
                    this.periksa();
                },
                pakaiKonfirmasi(k) {
                    this.bayar = 'Angsuran'; this.idKoreksi = ''; this.alasan = '';
                    this.idKonfirmasi = k.id;
                    this.tanggal = k.tanggal;
                    this.jumlah = k.jumlah;
                    this.no = k.ke ?? cfg.noBerikutnya;
                    this.pb = 'BRI';
                    this.manual = false;
                    this.periksa();
                    this.$nextTick(() => document.getElementById('f-ref')?.focus());
                },
                batal() {
                    Object.assign(this, { tanggal: new Date().toISOString().slice(0, 10), no: cfg.noBerikutnya, jumlah: '', pokok: '', jasa: '', manual: false,
                        bayar: 'Angsuran', pb: 'BRI', referensi: '', keterangan: '', idKoreksi: '', alasan: '', idKonfirmasi: '' });
                    this.periksa();
                },
                barisBaru() {
                    const b = [[cfg.akunPb[this.pb] ?? this.pb, this.nJumlah(), 0], [cfg.akunBagian.pokok, 0, this.nPokok()], [cfg.akunBagian.jasa, 0, this.nJasa()]];
                    if (this.lebih() > 0) b.push([cfg.akunBagian.lebih, 0, this.lebih()]);
                    return b.filter((x) => x[1] || x[2]).map(([akun, debet, kredit]) => ({ akun, debet, kredit }));
                },
                pesanKonfirmasi() {
                    const isi = `Rp${format(this.nJumlah())} (pokok ${format(this.nPokok())}, jasa ${format(this.nJasa())}${this.lebih() > 0 ? ', lebih bayar ' + format(this.lebih()) : ''}) diterima di ${this.pb}.`;
                    return this.bayar === 'Koreksi'
                        ? `Cicilan ${this.lama()?.no_bukti ?? ''} akan dibalik dengan jurnal pembalik, lalu dicatat ulang: ${isi} Data lama tidak dihapus.`
                        : `Cicilan ${isi} Jurnal dan kartu piutang langsung diperbarui.`;
                },
            }));
        });
    </script>
</x-layouts.app>
