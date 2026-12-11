@props(['varian' => 'utama', 'href' => null, 'type' => 'button', 'ikon' => null, 'kecil' => false])
@php
    $kelas = [
        'utama' => 'bg-navy-800 text-white hover:bg-navy-700 focus-visible:ring-navy-300',
        'bahaya' => 'bg-inti-600 text-white hover:bg-inti-700 focus-visible:ring-inti-200',
        'sekunder' => 'bg-kertas text-navy-800 ring-1 ring-slate-300 hover:bg-slate-50 focus-visible:ring-navy-200',
        'sukses' => 'bg-emerald-600 text-white hover:bg-emerald-700 focus-visible:ring-emerald-200',
        'hantu' => 'text-navy-700 hover:bg-navy-50 focus-visible:ring-navy-200',
    ][$varian] ?? 'bg-navy-800 text-white';

    $dasar = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl font-semibold transition focus:outline-none focus-visible:ring-4 disabled:cursor-not-allowed disabled:opacity-60 '
        .($kecil ? 'px-3 text-xs' : 'px-5 text-sm');
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $dasar.' '.$kelas]) }}>
        @if ($ikon) <x-ikon :nama="$ikon" class="h-4 w-4" /> @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $dasar.' '.$kelas]) }}>
        @if ($ikon) <x-ikon :nama="$ikon" class="h-4 w-4" /> @endif
        {{ $slot }}
    </button>
@endif
