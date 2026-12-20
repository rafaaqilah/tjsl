@props(['provinsi' => null, 'kabupaten' => null, 'wajib' => true, 'kosong' => '— Pilih —'])
{{-- Pilihan provinsi lalu kabupaten/kota (Banten, Jawa Barat, Jawa Tengah) --}}
@php
    $wilayah = config('tjsl.wilayah');
    $awalProvinsi = old('provinsi', $provinsi);
    $awalKabupaten = old('kabupaten', $kabupaten);
@endphp
<div x-data="{ wilayah: {{ Js::from($wilayah) }}, provinsi: {{ Js::from($awalProvinsi) }}, kabupaten: {{ Js::from($awalKabupaten) }} }" class="contents">
    <div>
        <label for="f-provinsi" class="mb-1.5 block text-sm font-medium text-slate-700">Provinsi @if ($wajib)<span class="text-inti-600">*</span>@endif</label>
        <select id="f-provinsi" name="provinsi" x-model="provinsi" x-on:change="kabupaten = ''" @required($wajib) data-cari="Cari provinsi…"
                class="block min-h-11 w-full rounded-xl border-0 bg-isian px-3.5 text-sm shadow-sm ring-1 ring-inset {{ $errors->has('provinsi') ? 'ring-inti-500' : 'ring-slate-300' }} focus:ring-2 focus:ring-navy-600">
            <option value="">{{ $kosong }}</option>
            @foreach (array_keys($wilayah) as $p)<option value="{{ $p }}" @selected($awalProvinsi === $p)>{{ $p }}</option>@endforeach
        </select>
        @error('provinsi')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="f-kabupaten" class="mb-1.5 block text-sm font-medium text-slate-700">Kabupaten/kota @if ($wajib)<span class="text-inti-600">*</span>@endif</label>
        <select id="f-kabupaten" name="kabupaten" x-model="kabupaten" @required($wajib) data-cari="Cari kabupaten/kota…" data-hampa="Pilih provinsi terlebih dahulu."
                class="block min-h-11 w-full rounded-xl border-0 bg-isian px-3.5 text-sm shadow-sm ring-1 ring-inset {{ $errors->has('kabupaten') ? 'ring-inti-500' : 'ring-slate-300' }} focus:ring-2 focus:ring-navy-600">
            <option value="">{{ $kosong }}</option>
            <template x-for="k in (wilayah[provinsi] ?? [])" :key="k"><option :value="k" x-text="k" :selected="k === kabupaten"></option></template>
        </select>
        @error('kabupaten')<p class="pesan-galat" data-galat-server>{{ $message }}</p>@enderror
    </div>
</div>
