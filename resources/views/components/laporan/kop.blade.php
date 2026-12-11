@props(['judul', 'periode' => null])
{{-- Kop laporan (jurnal, buku besar, neraca saldo): logo PT INTI, unit, judul, dan periode. Tampil di layar dan saat dicetak. --}}
<div {{ $attributes->merge(['class' => 'px-6 pt-6']) }}>
    <div class="flex items-center gap-5 border-b-4 border-double border-navy-800 pb-4">
        <x-logo class="!h-16 !w-16 ring-1 ring-slate-200" />
        <div class="min-w-0 flex-1">
            <p class="text-lg font-bold leading-tight text-navy-800">UNIT TJSL · PT INTI (Persero)</p>
            <p class="text-sm text-slate-600">Program Pendanaan Usaha Mikro dan Kecil (PUMK)</p>
        </div>
    </div>
    <div class="mt-4 text-center">
        <p class="text-base font-bold uppercase tracking-wide text-slate-800">{{ $judul }}</p>
        @if ($periode)<p class="text-sm font-medium text-slate-600">{{ $periode }}</p>@endif
    </div>
</div>
