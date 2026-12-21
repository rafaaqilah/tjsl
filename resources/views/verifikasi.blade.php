@php
    use App\Support\Fungsi;
    $ops = auth()->user()->punyaPeran('Staf Operasional');
    $warnaStatus = ['Menunggu' => ['#FFFBEB', '#B45309', '#FDE68A'], 'Diterima' => ['#ECFDF5', '#047857', '#A7F3D0'], 'Ditolak' => ['#FEF2F2', '#B91C1C', '#FECACA']];
    $lencana = function (string $nilai) use ($warnaStatus) {
        [$l, $t, $g] = $warnaStatus[$nilai] ?? ['#F1F5F9', '#475569', '#E2E8F0'];

        return '<span class="ec-lencana" style="background:'.$l.';color:'.$t.';box-shadow:inset 0 0 0 1px '.$g.'">'.e($nilai).'</span>';
    };
@endphp
<x-layouts.app judul="Verifikasi Konfirmasi" subjudul="Konfirmasi pembayaran dari Portal Mitra · diterima langsung menjadi jurnal angsuran">

    {{-- Tab status dengan jumlah --}}
    <div class="mb-6 flex flex-wrap gap-2">
        @foreach (['Menunggu', 'Diterima', 'Ditolak'] as $s)
            <a href="{{ route('verifikasi', ['status' => $s]) }}" @class(['inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-semibold ring-1', 'bg-navy-800 text-white ring-navy-800' => $status === $s, 'bg-kertas text-navy-800 ring-slate-300 hover:bg-slate-50' => $status !== $s]) style="gap: 8px">
                {{ $s }}
                <span class="vk-hitung" @if ($status === $s) style="background: rgba(255,255,255,.18); color: #FFFFFF" @endif>{{ $jumlahStatus[$s] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    @if ($lihat)
        {{-- ============ Detail konfirmasi (setelah Periksa) ============ --}}
        <div class="mb-6">
            <x-tombol :href="route('verifikasi', array_filter(['status' => $status, 'cari' => $cari ?: null, 'page' => request('page')]))" varian="sekunder" ikon="kembali">Kembali ke daftar</x-tombol>
        </div>
                @php
                    $kontrak = $lihat->pengguna?->kontrak;
                    $ekstensi = strtolower(pathinfo((string) $lihat->file_bukti, PATHINFO_EXTENSION));
                @endphp
                <x-kartu rapat>
                    {{-- Kepala --}}
                    <div class="vk-kepala">
                        <div class="min-w-0">
                            <p class="vk-kecil">Konfirmasi #{{ $lihat->id }} · dikirim {{ Fungsi::tanggal($lihat->created_at, 'd M Y H:i') }}</p>
                            <p class="vk-nama">{{ $kontrak?->nama_mitra ?? '–' }}</p>
                            <p class="text-sm text-slate-500">{{ $kontrak?->no_kontrak ?? '–' }}@if ($kontrak?->nama_usaha) · {{ $kontrak->nama_usaha }}@endif @if ($kontrak?->kabupaten) · {{ $kontrak->kabupaten }}@endif</p>
                        </div>
                        <div class="text-right">
                            {!! $lencana($lihat->status) !!}
                            <p class="vk-besar">{{ Fungsi::rupiah($lihat->jumlah) }}</p>
                        </div>
                    </div>

                    <div class="vk-badan">
                        {{-- Bukti transfer --}}
                        <div>
                            <p class="vk-judul-bagian">Bukti pembayaran</p>
                            @if (! $lihat->file_bukti)
                                <div class="vk-bukti vk-bukti-kosong">–</div>
                            @elseif ($ekstensi === 'pdf')
                                <iframe src="{{ route('verifikasi.bukti', $lihat) }}" class="vk-bukti" title="Bukti pembayaran"></iframe>
                            @else
                                <a href="{{ route('verifikasi.bukti', $lihat) }}" target="_blank" rel="noopener" title="Buka ukuran penuh">
                                    <img src="{{ route('verifikasi.bukti', $lihat) }}" alt="Bukti pembayaran" class="vk-bukti" style="object-fit: contain">
                                </a>
                            @endif
                            @if ($lihat->file_bukti)
                                <a href="{{ route('verifikasi.bukti', $lihat) }}" target="_blank" rel="noopener" class="tautan mt-2 inline-flex items-center text-sm" style="gap: 6px"><x-ikon nama="unduh" class="h-4 w-4" /> Buka di tab baru</a>
                            @endif
                        </div>

                        {{-- Data --}}
                        <div class="space-y-5">
                            <div>
                                <p class="vk-judul-bagian">Data dari mitra</p>
                                <dl class="vk-dl">
                                    <div><dt>Tanggal bayar</dt><dd>{{ Fungsi::tanggal($lihat->tanggal_bayar, 'd F Y') }}</dd></div>
                                    <div><dt>Angsuran ke</dt><dd>{{ $lihat->angsuran_ke ?? '–' }}</dd></div>
                                    <div><dt>Nama pengirim</dt><dd>{{ $lihat->nama_pengirim ?: '–' }}</dd></div>
                                    <div><dt>Catatan</dt><dd>{{ $lihat->catatan ?: '–' }}</dd></div>
                                </dl>
                            </div>

                            @if ($posisi)
                                <div>
                                    <p class="vk-judul-bagian">Posisi pinjaman saat ini</p>
                                    <div class="ec-bagi">
                                        <div><p>Cicilan/bulan</p><p>{{ Fungsi::angka($kontrak->angsuran_bulanan) }}</p></div>
                                        <div><p>Saldo pinjaman</p><p>{{ Fungsi::angka($posisi['saldo_jumlah']) }}</p></div>
                                        <div><p>Tunggakan</p><p @if ($posisi['tunggakan'] > 0) style="color:#B91C1C" @endif>{{ Fungsi::angka($posisi['tunggakan']) }}</p></div>
                                    </div>
                                </div>
                            @endif

                            @if ($rincian)
                                <div>
                                    <p class="vk-judul-bagian">Bila diterima, dicatat sebagai</p>
                                    <div class="ec-bagi">
                                        <div><p>Jasa</p><p>{{ Fungsi::angka($rincian['jasa']) }}</p></div>
                                        <div><p>Pokok</p><p>{{ Fungsi::angka($rincian['pokok']) }}</p></div>
                                        <div><p>Lebih bayar</p><p>{{ Fungsi::angka($rincian['lebih']) }}</p></div>
                                    </div>
                                </div>
                            @endif

                            @if ($lihat->status === 'Ditolak')
                                <div class="vk-catatan" style="background:#FEF2F2; box-shadow: inset 0 0 0 1px #FECACA; color:#991B1B">
                                    <p class="font-semibold">Alasan penolakan</p>
                                    <p>{{ $lihat->alasan_tolak }}</p>
                                </div>
                            @endif
                            @if ($lihat->status !== 'Menunggu')
                                <dl class="vk-dl">
                                    @if ($lihat->jurnal)<div><dt>Jurnal</dt><dd class="font-mono">{{ $lihat->jurnal->no_bukti }}</dd></div>@endif
                                    <div><dt>Diperiksa oleh</dt><dd>{{ $lihat->verifikator?->nama ?? '–' }}</dd></div>
                                    <div><dt>Diperiksa</dt><dd>{{ Fungsi::tanggal($lihat->updated_at, 'd M Y H:i') }}</dd></div>
                                </dl>
                            @endif
                        </div>
                    </div>

                    {{-- Aksi --}}
                    @if ($ops && $lihat->status === 'Menunggu')
                        <div class="vk-aksi" x-data="{ tolak: {{ $errors->has('alasan_tolak') ? 'true' : 'false' }} }">
                            <div x-show="!tolak" class="vk-aksi-baris">
                                <x-tombol type="button" varian="sekunder" x-on:click="tolak = true; $nextTick(() => $refs.alasan.focus())">Tolak</x-tombol>
                                <form method="POST" action="{{ route('verifikasi.terima', $lihat) }}" x-data="{ kirim: false }" x-on:submit="kirim = true"
                                      data-judul="Terima konfirmasi ini?" data-konfirmasi="Pembayaran {{ Fungsi::rupiah($lihat->jumlah) }} akan langsung dicatat sebagai jurnal angsuran. Pastikan dana sudah masuk di mutasi rekening." data-tombol="Ya, terima">
                                    @csrf
                                    <x-tombol type="submit" varian="sukses" ikon="centang" x-bind:disabled="kirim">Terima & catat cicilan</x-tombol>
                                </form>
                            </div>
                            <form x-show="tolak" x-cloak method="POST" action="{{ route('verifikasi.tolak', $lihat) }}" data-bahaya data-judul="Tolak konfirmasi ini?" data-konfirmasi="Mitra akan melihat alasan penolakan di portal." data-tombol="Ya, tolak" class="space-y-3">
                                @csrf
                                <div>
                                    <label for="f-alasan-tolak" class="ec-label">Alasan penolakan <span class="wajib">*</span></label>
                                    <textarea id="f-alasan-tolak" name="alasan_tolak" x-ref="alasan" class="ec-isian" rows="2" maxlength="255" required minlength="5" @error('alasan_tolak') aria-invalid="true" @enderror>{{ old('alasan_tolak') }}</textarea>
                                    @error('alasan_tolak')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
                                </div>
                                <div class="vk-aksi-baris">
                                    <x-tombol type="button" varian="sekunder" x-on:click="tolak = false">Batal</x-tombol>
                                    <x-tombol type="submit" varian="bahaya">Tolak konfirmasi</x-tombol>
                                </div>
                            </form>
                        </div>
                    @endif
                </x-kartu>
    @else
        {{-- ============ Daftar konfirmasi ============ --}}
        <x-kartu rapat>
            <form method="GET" class="rp-filter border-b border-slate-100 px-6 py-4">
                <input type="hidden" name="status" value="{{ $status }}">
                <x-field name="cari" label="Cari no kontrak / nama" :value="$cari" class="w-64" />
                <x-tombol-filter />
            </form>
            <div class="overflow-x-auto">
                <table class="tabel">
                    <thead><tr><th>No</th><th>Dikirim</th><th>Mitra</th><th>Tanggal bayar</th><th>Angsuran ke</th><th class="angka">Jumlah</th><th>Status</th><th class="aksi">Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($daftarKonfirmasi as $k)
                            @php $kt = $k->pengguna?->kontrak; @endphp
                            <tr>
                                <td class="tabular-nums">{{ $daftarKonfirmasi->firstItem() + $loop->index }}</td>
                                <td class="whitespace-nowrap">{{ Fungsi::tanggal($k->created_at, 'd M Y H:i') }}<p class="text-xs text-slate-500">{{ $k->created_at?->locale('id')->diffForHumans() }}</p></td>
                                <td>
                                    <p class="font-semibold text-navy-800">{{ $kt?->nama_mitra ?? '–' }}</p>
                                    <p class="text-xs text-slate-500"><span class="font-mono font-semibold">{{ $k->pengguna?->no_kontrak ?? '–' }}</span> · {{ $kt?->kabupaten ?? '–' }}</p>
                                </td>
                                <td class="whitespace-nowrap">{{ Fungsi::tanggal($k->tanggal_bayar) }}</td>
                                <td class="tabular-nums">{{ $k->angsuran_ke ?? '–' }}</td>
                                <td class="angka font-semibold">{{ Fungsi::rupiah($k->jumlah) }}</td>
                                <td>{!! $lencana($k->status) !!}</td>
                                <td class="aksi">
                                    <x-tombol :href="route('verifikasi', array_filter(['status' => $status, 'cari' => $cari ?: null, 'page' => request('page'), 'lihat' => $k->id]))"
                                              :varian="$k->status === 'Menunggu' && $ops ? 'utama' : 'sekunder'" kecil :ikon="$k->status === 'Menunggu' && $ops ? 'centang' : null">{{ $k->status === 'Menunggu' && $ops ? 'Periksa' : 'Lihat' }}</x-tombol>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8">
                                <div class="vk-kosong">
                                    <span class="vk-kosong-ikon"><x-ikon nama="centang" class="h-6 w-6" /></span>
                                    <p class="mt-3 font-semibold text-navy-800">{{ $status === 'Menunggu' ? 'Semua konfirmasi sudah diperiksa' : 'Tidak ada konfirmasi '.strtolower($status) }}</p>
                                    @if ($cari)<p class="mt-1 text-sm text-slate-500">untuk pencarian "{{ $cari }}"</p>@endif
                                </div>
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($daftarKonfirmasi->hasPages())
                <div class="border-t border-slate-100 px-6 py-4">{{ $daftarKonfirmasi->links() }}</div>
            @endif
        </x-kartu>
    @endif
</x-layouts.app>
