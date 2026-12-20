@props(['name', 'label', 'jenis' => 'text', 'value' => null, 'opsi' => [], 'kosong' => '— Pilih —', 'hint' => null, 'wajib' => false, 'baris' => 3, 'dataOpsi' => []])
{{-- Satu komponen untuk input, select, dan textarea. jenis: text|date|month|number|password|file|uang|select|textarea
     dataOpsi: [nilai => ['data-tanggal' => '2026-12-01', ...]] untuk atribut tambahan per <option>.
     Tambahkan atribut data-cari pada select agar bisa dicari (public/js/isian.js). --}}
@php
    $id = $attributes->get('id', 'f-'.str_replace(['.', '[', ']'], '-', $name));
    $kunci = str_replace(['[', ']'], ['.', ''], $name);
    $galat = $errors->first($kunci);
    $isi = old($kunci, $value);
    $kelas = 'block w-full rounded-xl border-0 bg-isian px-3.5 text-sm text-slate-800 shadow-sm ring-1 ring-inset placeholder:text-slate-400 focus:ring-2 focus:ring-inset focus:ring-navy-600 '
        .($galat ? 'ring-inti-500' : 'ring-slate-300');
@endphp
<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-medium text-slate-700">{{ $label }} @if ($wajib)<span class="text-inti-600">*</span>@endif</label>
    @if ($jenis === 'select')
        <select id="{{ $id }}" name="{{ $name }}" @required($wajib) {{ $attributes->except(['class', 'id']) }} @if ($galat) aria-invalid="true" @endif class="{{ $kelas }} min-h-11">
            @if ($kosong !== false)<option value="">{{ $kosong }}</option>@endif
            @foreach ($opsi as $nilai => $teks)
                @if (is_array($teks))
                    <optgroup label="{{ $nilai }}">
                        @foreach ($teks as $n => $t)
                            <option value="{{ is_int($n) ? $t : $n }}" @selected((string) $isi === (string) (is_int($n) ? $t : $n))>{{ $t }}</option>
                        @endforeach
                    </optgroup>
                @else
                    <option value="{{ $nilai }}" @selected((string) $isi === (string) $nilai) @foreach ($dataOpsi[$nilai] ?? [] as $atr => $isiAtr) {{ $atr }}="{{ $isiAtr }}" @endforeach>{{ $teks }}</option>
                @endif
            @endforeach
        </select>
    @elseif ($jenis === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $baris }}" @required($wajib) {{ $attributes->except(['class', 'id']) }} @if ($galat) aria-invalid="true" @endif class="{{ $kelas }} py-2.5">{{ $isi }}</textarea>
    @elseif ($jenis === 'uang')
        {{-- Isian uang: awalan Rp, titik ribuan otomatis, dan terbilang (public/js/isian.js) --}}
        <div class="uang-bungkus relative">
            <span class="uang-rp">Rp</span>
            <input id="{{ $id }}" name="{{ $name }}" type="text" @required($wajib) inputmode="numeric" autocomplete="off" placeholder="0" data-uang
                   value="{{ is_numeric($isi) ? \App\Support\Fungsi::angka($isi) : $isi }}"
                   {{ $attributes->except(['class', 'id']) }} @if ($galat) aria-invalid="true" @endif class="{{ $kelas }} min-h-11 text-right tabular-nums">
        </div>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $jenis }}" @required($wajib)
               @if (! in_array($jenis, ['password', 'file'], true)) value="{{ $isi }}" @endif
               {{ $attributes->except(['class', 'id']) }} @if ($galat) aria-invalid="true" @endif class="{{ $kelas }} min-h-11 {{ $jenis === 'file' ? 'py-2 file:mr-3 file:rounded-lg file:border-0 file:bg-navy-50 file:px-3 file:py-1.5 file:text-navy-700' : '' }}">
    @endif
    @if ($galat)
        <p class="pesan-galat" data-galat-server>{{ $galat }}</p>
    @elseif ($hint)
        <p class="hint-isian mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @endif
</div>
