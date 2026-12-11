{{--
    Pop-up konfirmasi sebelum setiap form yang menyimpan data dikirim (POST/PUT).
    Pesan bisa diatur per form: data-konfirmasi="..." dan data-judul="...".
    Form yang tidak perlu ditanya diberi atribut data-tanpa-konfirmasi.
--}}
<div x-data x-cloak x-show="$store.konfirmasi.buka" x-on:keydown.escape.window="$store.konfirmasi.batal()"
     class="fixed inset-0 z-50 flex items-center justify-center p-4 print:hidden" role="dialog" aria-modal="true" aria-labelledby="judul-konfirmasi">
    <div class="absolute inset-0 bg-navy-950/50" x-on:click="$store.konfirmasi.batal()" x-show="$store.konfirmasi.buka" x-transition.opacity></div>
    <div class="relative w-full max-w-md rounded-3xl bg-kertas p-6 shadow-2xl ring-1 ring-slate-200" x-show="$store.konfirmasi.buka" x-transition>
        <div class="flex items-start gap-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl"
                  :class="$store.konfirmasi.bahaya ? 'bg-inti-50 text-inti-600' : 'bg-navy-50 text-navy-700'">
                <x-ikon nama="peringatan" class="h-6 w-6" />
            </span>
            <div class="min-w-0 flex-1">
                <h2 id="judul-konfirmasi" class="text-lg font-bold text-navy-800" x-text="$store.konfirmasi.judul"></h2>
                <p class="mt-1 text-sm text-slate-600" x-text="$store.konfirmasi.pesan"></p>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-3">
            <button type="button" class="inline-flex min-h-11 items-center rounded-xl px-5 text-sm font-semibold text-navy-800 ring-1 ring-slate-300 hover:bg-slate-100"
                    x-on:click="$store.konfirmasi.batal()">Periksa lagi</button>
            <button type="button" x-ref="ya" class="inline-flex min-h-11 items-center rounded-xl px-5 text-sm font-semibold text-white"
                    :class="$store.konfirmasi.bahaya ? 'bg-inti-600 hover:bg-inti-700' : 'bg-navy-800 hover:bg-navy-700'"
                    x-effect="$store.konfirmasi.buka && $nextTick(() => $refs.ya.focus())"
                    x-on:click="$store.konfirmasi.lanjut()" x-text="$store.konfirmasi.tombol"></button>
        </div>
    </div>
</div>
