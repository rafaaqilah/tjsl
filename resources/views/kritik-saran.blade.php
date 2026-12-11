@php use App\Support\Fungsi; $ops = auth()->user()->punyaPeran('Staf Operasional'); @endphp
@isset($tanggapi)
<x-layouts.app judul="Tanggapi Kritik & Saran" :subjudul="($tanggapi->pengguna?->no_kontrak ?? '').' · '.($tanggapi->pengguna?->nama ?? '')">
    <div class="mb-6"><x-tombol :href="route('kritik-saran')" varian="sekunder" ikon="kembali">Kembali ke daftar kritik & saran</x-tombol></div>
    <x-kartu :judul="'Pesan dari '.($tanggapi->pengguna?->nama ?? 'Mitra')" :keterangan="Fungsi::tanggal($tanggapi->created_at, 'd M Y H:i')">
        <p class="whitespace-pre-line rounded-2xl bg-slate-50 p-4 text-sm text-slate-700">{{ $tanggapi->isi }}</p>
        <form method="POST" action="{{ route('kritik-saran.tanggapi', $tanggapi) }}" class="mt-6 space-y-4" data-judul="Kirim tanggapan?" data-konfirmasi="Tanggapan akan langsung bisa dibaca Mitra Binaan di portal.">
            @csrf @method('PUT')
            <x-field name="tanggapan" label="Tanggapan" jenis="textarea" baris="5" wajib :value="$tanggapi->tanggapan" />
            <div class="flex justify-end gap-3"><x-tombol :href="route('kritik-saran')" varian="sekunder">Batal</x-tombol><x-tombol type="submit" ikon="kirim">Kirim tanggapan</x-tombol></div>
        </form>
    </x-kartu>
</x-layouts.app>
@else
<x-layouts.app judul="Kritik & Saran" subjudul="Masukan dari Mitra Binaan lewat portal">
    <div class="mb-6 flex flex-wrap gap-2">
        @foreach ([null => 'Semua', 'Baru' => 'Baru', 'Ditanggapi' => 'Ditanggapi'] as $nilai => $label)
            <a href="{{ route('kritik-saran', array_filter(['status' => $nilai])) }}" @class(['inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-semibold ring-1', 'bg-navy-800 text-white ring-navy-800' => $status === ($nilai ?: null), 'bg-kertas text-navy-800 ring-slate-300' => $status !== ($nilai ?: null)])>{{ $label }}</a>
        @endforeach
    </div>
    <div class="space-y-4">
        @forelse ($daftarKritik as $k)
            <x-kartu>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold text-navy-800">{{ $k->pengguna?->no_kontrak }} · {{ $k->pengguna?->nama }}</p>
                        <p class="text-xs text-slate-500">{{ Fungsi::tanggal($k->created_at, 'd M Y H:i') }} · {{ $k->pengguna?->kontrak?->kabupaten }}</p>
                    </div>
                    <x-status :nilai="$k->status" />
                </div>
                <p class="mt-3 whitespace-pre-line text-sm text-slate-700">{{ $k->isi }}</p>
                @if ($k->tanggapan)
                    <div class="mt-4 rounded-xl bg-navy-50 p-3 text-sm text-navy-800"><p class="text-xs font-semibold">Tanggapan</p><p class="whitespace-pre-line">{{ $k->tanggapan }}</p></div>
                @elseif ($ops)
                    <div class="mt-4"><x-tombol :href="route('kritik-saran.form', $k)" varian="sekunder" kecil ikon="ubah">Tanggapi</x-tombol></div>
                @endif
            </x-kartu>
        @empty
            <x-kartu><p class="py-6 text-center text-sm text-slate-500">Belum ada kritik dan saran.</p></x-kartu>
        @endforelse
    </div>
    <div class="mt-4">{{ $daftarKritik->links() }}</div>
</x-layouts.app>
@endisset
