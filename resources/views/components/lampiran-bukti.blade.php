@props(['bukti'])
{{-- Ikon lampiran (📎 + jumlah) yang membuka daftar file bukti penagihan. --}}
@if ($bukti->isNotEmpty())
    <span class="relative inline-block shrink-0" x-data="{ buka: false }" x-on:click.outside="buka = false">
        <button type="button" class="inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold text-navy-700 hover:bg-slate-100" style="box-shadow: inset 0 0 0 1px #CBD5E1"
                x-on:click="buka = ! buka" title="Lihat bukti penagihan">📎 {{ $bukti->count() }}</button>
        <span x-show="buka" x-cloak class="absolute right-0 z-30 mt-1 block w-64 rounded-xl bg-white py-1 text-left" style="box-shadow: 0 0 0 1px #E2E8F0, 0 12px 28px -10px rgba(15,23,42,.3)">
            @foreach ($bukti as $b)
                <a href="{{ route('tagihan.bukti.lihat', $b) }}" target="_blank" rel="noopener" class="flex items-center gap-2 px-3 py-2 text-xs hover:bg-slate-50">
                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded font-bold" style="font-size:10px;{{ $b->gambar() ? 'background:#EFF6FF;color:#1D4ED8' : 'background:#FEF2F2;color:#B91C1C' }}">{{ $b->gambar() ? 'IMG' : 'PDF' }}</span>
                    <span class="min-w-0 flex-1 truncate text-slate-700">{{ $b->nama_file }}</span>
                    <span class="shrink-0 text-slate-400">{{ $b->ukuran >= 1048576 ? number_format($b->ukuran / 1048576, 1, ',', '.').' MB' : max(1, round($b->ukuran / 1024)).' KB' }}</span>
                </a>
            @endforeach
        </span>
    </span>
@endif
