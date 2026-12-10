<div wire:poll.{{ $intervalDetik }}s="perbarui"
     x-data="{ buka: false, popup: [] }"
     x-on:notifikasi-baru.window="
        $event.detail.daftar.forEach(n => {
            popup.push(n);
            setTimeout(() => { popup = popup.filter(p => p.id !== n.id) }, 8000);
        })
     "
     class="relative">

    <button type="button"
            x-on:click="buka = !buka"
            class="relative inline-flex h-11 w-11 items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-[#172B66]"
            aria-label="Notifikasi, {{ $jumlah }} belum dibaca">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
        </svg>
        @if ($jumlah > 0)
            <span class="absolute -right-0.5 -top-0.5 inline-flex min-w-[1.25rem] items-center justify-center rounded-full bg-[#DC2626] px-1.5 text-xs font-semibold leading-5 text-white">
                {{ $jumlah > 99 ? '99+' : $jumlah }}
            </span>
        @endif
    </button>

    <div x-show="buka"
         x-on:click.outside="buka = false"
         x-transition
         style="display: none"
         class="absolute right-0 z-40 mt-2 w-80 overflow-hidden rounded-2xl bg-white shadow-lg ring-1 ring-slate-200">
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
            <p class="text-sm font-semibold text-slate-800">Notifikasi</p>
            @if ($jumlah > 0)
                <button type="button" wire:click="bacaSemua" class="min-h-[44px] px-2 text-xs font-medium text-[#172B66] hover:underline">
                    Tandai semua dibaca
                </button>
            @endif
        </div>

        <ul class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
            @forelse ($daftar as $n)
                <li wire:key="notif-{{ $n['id'] }}">
                    <button type="button" wire:click="baca({{ $n['id'] }})" class="block min-h-[44px] w-full px-4 py-3 text-left hover:bg-slate-50">
                        <p class="text-sm font-medium text-slate-800">{{ $n['judul'] }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $n['pesan'] }}</p>
                    </button>
                </li>
            @empty
                <li class="px-4 py-6 text-center text-sm text-slate-500">Tidak ada notifikasi baru.</li>
            @endforelse
        </ul>
    </div>

    <div class="pointer-events-none fixed bottom-4 right-4 z-50 flex w-80 flex-col gap-3" aria-live="polite">
        <template x-for="n in popup" :key="n.id">
            <div class="pointer-events-auto rounded-2xl border-l-4 border-[#DC2626] bg-white p-4 shadow-lg ring-1 ring-slate-200">
                <p class="text-sm font-semibold text-slate-800" x-text="n.judul"></p>
                <p class="mt-1 text-xs text-slate-600" x-text="n.pesan"></p>
                <button type="button"
                        x-on:click="$wire.baca(n.id)"
                        class="mt-2 min-h-[44px] text-xs font-semibold text-[#172B66] hover:underline">
                    Lihat
                </button>
            </div>
        </template>
    </div>
</div>
