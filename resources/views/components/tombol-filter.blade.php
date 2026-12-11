{{-- Tombol filter: "Cari" untuk menerapkan, "Reset" untuk menghapus semua filter. Pilihan (select) langsung diterapkan otomatis. --}}
@php $adaFilter = collect(request()->except(['page', 'lihat', 'unduh']))->filter(fn ($v) => filled($v))->isNotEmpty(); @endphp
<div class="flex items-end gap-2">
    <x-tombol type="submit" ikon="cari">Cari</x-tombol>
    @if ($adaFilter)
        <x-tombol :href="url()->current()" varian="sekunder" ikon="tutup" title="Hapus semua filter">Reset</x-tombol>
    @endif
</div>
