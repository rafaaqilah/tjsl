@props(['action', 'langkah' => [], 'kolom' => [], 'judul' => null, 'batal' => null, 'simpan' => 'Simpan', 'metode' => null, 'mulai' => 1])
{{-- Form bertahap (wizard): satu langkah tampil per layar.
     Isi slot dengan <div x-ref="l1" x-show="langkah === 1">…</div>, <div x-ref="l2" x-show="langkah === 2" x-cloak>…</div>, dst.
     kolom: [nomor langkah => [nama field]] supaya bila ada galat dari server, wizard membuka langkah yang salah. --}}
@php
    $jumlah = count($langkah);
    $awal = $mulai;
    if ($errors->any()) {
        $awal = $jumlah;
        foreach (array_reverse($kolom, true) as $n => $daftar) {
            foreach ($daftar as $k) {
                if ($errors->has($k)) { $awal = $n; }
            }
        }
    }
@endphp
<section class="mb-6 rounded-3xl bg-kertas shadow-sm ring-1 ring-slate-200/70">
    @if ($judul)
        <div class="border-b border-slate-100 px-6 py-4"><h2 class="text-base font-semibold text-navy-800">{{ $judul }}</h2></div>
    @endif
    <form method="POST" action="{{ $action }}"
          x-data="{
              kirim: false, langkah: {{ $awal }}, jumlah: {{ $jumlah }},
              sah(n) { let ok = true; this.$refs['l' + n]?.querySelectorAll('input, select, textarea').forEach((el) => { if (ok && el.willValidate && ! el.checkValidity()) ok = false; }); return ok; },
              ke(n) { if (n > this.langkah) { for (let i = this.langkah; i < n; i++) { if (! this.sah(i)) { this.langkah = i; return; } } } this.langkah = n; window.scrollTo({ top: Math.max(0, this.$root.getBoundingClientRect().top + window.scrollY - 90), behavior: 'smooth' }); },
              pindahKeGalat(el) { for (let n = 1; n <= this.jumlah; n++) { if (this.$refs['l' + n]?.contains(el)) { this.langkah = n; break; } } }
          }"
          x-on:invalid.capture="pindahKeGalat($event.target)"
          x-on:submit="kirim = true"
          {{ $attributes }}>
        @csrf
        @if ($metode) @method($metode) @endif

        <div class="rp-stepper">
            @foreach ($langkah as $i => $judulL)
                @php $n = $i + 1; @endphp
                @if ($n > 1)<span class="rp-garis-step" x-bind:class="langkah >= {{ $n }} && 'terisi'"></span>@endif
                <button type="button" class="rp-step" x-on:click="ke({{ $n }})" x-bind:class="{ 'aktif': langkah === {{ $n }}, 'selesai': langkah > {{ $n }} }">
                    <span class="rp-bulat"><span x-show="langkah <= {{ $n }}">{{ $n }}</span><span x-show="langkah > {{ $n }}" x-cloak>✓</span></span>
                    <span class="rp-step-judul">{{ $judulL }}</span>
                </button>
            @endforeach
        </div>

        <div class="p-6">{{ $slot }}</div>

        <div class="rp-kaki-step">
            @if ($batal)<x-tombol :href="$batal" varian="sekunder">Batal</x-tombol>@else<span></span>@endif
            <div class="flex flex-wrap items-center gap-3">
                <x-tombol type="button" varian="sekunder" ikon="kembali" x-show="langkah > 1" x-on:click="ke(langkah - 1)">Sebelumnya</x-tombol>
                <x-tombol type="button" x-show="langkah < jumlah" x-on:click="ke(langkah + 1)">Lanjut</x-tombol>
                <x-tombol type="submit" ikon="centang" x-show="langkah === jumlah" x-bind:disabled="kirim">{{ $simpan }}</x-tombol>
            </div>
        </div>
    </form>
</section>
