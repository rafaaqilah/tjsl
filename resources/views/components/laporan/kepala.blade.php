@props(['judul', 'sampai'])
{{-- Kepala setiap halaman laporan, seperti Laporan Manajemen Program TJSL --}}
<div class="mb-4 text-center">
    <p class="text-sm font-bold uppercase tracking-wide text-navy-800">Tanggung Jawab Sosial Lingkungan (TJSL)</p>
    <p class="text-sm font-bold uppercase text-navy-800">Per {{ \App\Support\Fungsi::tanggal($sampai, 'd F Y') }}</p>
    <p class="mt-2 text-base font-bold uppercase text-slate-800">{{ $judul }}</p>
</div>
