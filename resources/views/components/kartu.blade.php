@props(['judul' => null, 'keterangan' => null, 'rapat' => false])
<section {{ $attributes->merge(['class' => 'rounded-3xl bg-kertas shadow-sm ring-1 ring-slate-200/70 print:rounded-none print:shadow-none print:ring-0']) }}>
    @if ($judul || isset($aksi))
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-6 py-4">
            <div>
                @if ($judul)<h2 class="text-base font-semibold text-navy-800">{{ $judul }}</h2>@endif
                @if ($keterangan)<p class="mt-0.5 text-sm text-slate-500">{{ $keterangan }}</p>@endif
            </div>
            @isset($aksi)<div class="flex flex-wrap items-center gap-2 print:hidden">{{ $aksi }}</div>@endisset
        </div>
    @endif
    <div @class(['p-6' => ! $rapat])>{{ $slot }}</div>
</section>
