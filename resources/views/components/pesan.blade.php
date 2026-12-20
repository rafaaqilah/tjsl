{{-- Pesan sukses, peringatan, galat, dan ringkasan kesalahan isian.
     Kesalahan per field juga ditempel di bawah field-nya (lihat resources/js/app.js). --}}
@if ($errors->any())
    <script>window.galatServer = {{ \Illuminate\Support\Js::from($errors->getMessages()) }};</script>
@endif
@foreach (['sukses' => ['emerald', 'centang'], 'peringatan' => ['amber', 'peringatan'], 'galat' => ['inti', 'peringatan']] as $kunci => [$warna, $ikon])
    @if (session($kunci))
        <div @class([
            'mb-6 flex items-start gap-3 rounded-2xl border p-4 text-sm print:hidden',
            'border-emerald-200 bg-emerald-50 text-emerald-800' => $warna === 'emerald',
            'border-amber-200 bg-amber-50 text-amber-800' => $warna === 'amber',
            'border-inti-200 bg-inti-50 text-inti-700' => $warna === 'inti',
        ]) role="status">
            <x-ikon :nama="$ikon" class="mt-0.5 shrink-0" />
            <div class="flex-1">
                <p class="select-all">{{ session($kunci) }}</p>
            </div>
        </div>
    @endif
@endforeach
@if ($errors->any())
    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-inti-200 bg-inti-50 p-4 text-sm text-inti-700 print:hidden" role="alert">
        <x-ikon nama="peringatan" class="mt-0.5 shrink-0" />
        <div>
            <p class="font-semibold">Periksa kembali isian berikut:</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-5">@foreach ($errors->all() as $pesan)<li>{{ $pesan }}</li>@endforeach</ul>
        </div>
    </div>
@endif
