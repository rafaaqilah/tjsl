{{-- Logo PT INTI dalam bingkai bulat. File resmi: public/img/logo-inti.png. Bila belum ada, tampil teks pengganti. --}}
<span {{ $attributes->merge(['class' => 'flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-full bg-white']) }}>
    @if (file_exists(public_path('img/logo-inti.png')))
        <img src="{{ asset('img/logo-inti.png') }}" alt="PT INTI (Persero)" class="h-auto w-[74%] object-contain">
    @else
        <span class="text-sm font-extrabold tracking-tight text-inti-600">INTI</span>
    @endif
</span>
