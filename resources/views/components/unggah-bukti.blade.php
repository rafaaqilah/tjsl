@props(['name' => 'bukti', 'label' => 'Bukti penagihan', 'maks' => 3, 'maksKb' => 2048, 'bantuan' => "''", 'wajib' => 'false', 'sudahAda' => 0])
{{-- Unggah bukti: seret & lepas atau klik; pratinjau gambar / ikon PDF, nama, ukuran, tombol hapus per file.
     bantuan & wajib berupa ekspresi Alpine (boleh memakai variabel dari x-data induk, mis. "cara"). --}}
@php
    $galat = $errors->first($name) ?: $errors->first($name.'.*');
    $batas = max(0, $maks - $sudahAda);
@endphp
<div {{ $attributes->merge(['class' => '']) }}
     x-data="{
        daftar: [], seret: false, galat: '', batas: {{ $batas }}, maksKb: {{ $maksKb }},
        get bantuanTeks() { return {{ $bantuan }}; },
        get wajibIsi() { return {{ $wajib }}; },
        ukuranTeks(b) { return b >= 1048576 ? (b / 1048576).toFixed(2).replace('.', ',') + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; },
        tambah(berkas) {
            this.galat = '';
            for (const f of berkas) {
                const ext = (f.name.split('.').pop() || '').toLowerCase();
                if (! ['jpg', 'jpeg', 'png', 'pdf'].includes(ext)) { this.galat = f.name + ': format harus JPG, JPEG, PNG, atau PDF.'; continue; }
                if (f.size > this.maksKb * 1024) { this.galat = f.name + ': ukuran melebihi 2 MB.'; continue; }
                if (this.daftar.length >= this.batas) { this.galat = 'Maksimal ' + this.batas + ' file.'; break; }
                const pdf = ext === 'pdf';
                this.daftar.push({ file: f, nama: f.name, ukuran: f.size, pdf: pdf, url: pdf ? null : URL.createObjectURL(f) });
            }
            this.sinkron();
        },
        hapus(i) { const x = this.daftar[i]; if (x.url) URL.revokeObjectURL(x.url); this.daftar.splice(i, 1); this.galat = ''; this.sinkron(); },
        sinkron() { const dt = new DataTransfer(); this.daftar.forEach((x) => dt.items.add(x.file)); this.$refs.input.files = dt.files; this.$refs.input.dispatchEvent(new Event('change')); }
     }">
    <span class="mb-1.5 block text-sm font-medium text-slate-700">{{ $label }} <span class="text-inti-600" x-show="wajibIsi" x-cloak>*</span></span>
    <label class="flex cursor-pointer flex-col items-center justify-center rounded-xl px-4 py-5 text-center transition"
           x-show="daftar.length < batas"
           x-bind:style="seret ? 'background:#EEF2FA; box-shadow: inset 0 0 0 2px #1F3572' : 'background:#FFFFFF; box-shadow: inset 0 0 0 1.5px {{ $galat ? '#DC2626' : '#CBD5E1' }}; border: 0'"
           style="border-style: dashed"
           x-on:dragover.prevent="seret = true" x-on:dragleave.prevent="seret = false" x-on:drop.prevent="seret = false; tambah([...$event.dataTransfer.files])">
        <input type="file" name="{{ $name }}[]" multiple accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" class="sr-only" x-ref="input"
               x-bind:required="wajibIsi && daftar.length === 0" x-on:change="if ($event.isTrusted) tambah([...$event.target.files])">
        <svg class="text-slate-400" style="width:28px;height:28px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0l-4 4m4-4l4 4M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
        <span class="mt-2 text-sm font-semibold text-navy-800">Seret file ke sini atau klik untuk memilih</span>
        <span class="mt-0.5 text-xs text-slate-500">JPG, PNG, atau PDF · maks. 2 MB per file · <span x-text="'sisa ' + (batas - daftar.length) + ' file'"></span></span>
    </label>
    <p class="hint-isian mt-1.5 text-xs text-slate-500" x-show="bantuanTeks" x-text="bantuanTeks"></p>

    <ul class="mt-3 space-y-2" x-show="daftar.length" x-cloak>
        <template x-for="(x, i) in daftar" :key="x.nama + i">
            <li class="flex items-center gap-3 rounded-xl bg-white px-3 py-2" style="box-shadow: inset 0 0 0 1px #E2E8F0">
                <template x-if="! x.pdf"><img :src="x.url" alt="" class="h-11 w-11 shrink-0 rounded-lg" style="object-fit: cover; box-shadow: inset 0 0 0 1px #E2E8F0"></template>
                <template x-if="x.pdf"><span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-xs font-bold" style="background:#FEF2F2; color:#B91C1C">PDF</span></template>
                <span class="min-w-0 flex-1"><span class="block truncate text-sm font-medium text-slate-800" x-text="x.nama"></span><span class="block text-xs text-slate-500" x-text="ukuranTeks(x.ukuran)"></span></span>
                <button type="button" class="rounded-lg px-2 py-1 text-xs font-semibold text-inti-700 hover:bg-inti-50" x-on:click="hapus(i)">Hapus</button>
            </li>
        </template>
    </ul>
    <p class="pesan-galat" x-show="galat" x-text="galat" x-cloak></p>
    @if ($galat)<p class="pesan-galat" data-galat-server x-show="! galat">{{ $galat }}</p>@endif
</div>
