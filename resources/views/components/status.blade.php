@props(['nilai'])
@php
    $warna = match ((string) $nilai) {
        'Lancar', 'Diterima', 'Layak', 'Ditanggapi', 'Aktif', 'Dikontrakkan', 'Dikembalikan' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'Kurang Lancar', 'Menunggu', 'Disurvei', 'Baru', 'Disimpan' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'Diragukan', 'Diajukan' => 'bg-orange-50 text-orange-700 ring-orange-200',
        'Macet', 'Ditolak', 'Tidak Layak', 'Nonaktif', 'Hapus Buku' => 'bg-inti-50 text-inti-700 ring-inti-200',
        'Angsuran', 'Penyaluran', 'Otomatis' => 'bg-navy-50 text-navy-700 ring-navy-200',
        default => 'bg-slate-100 text-slate-700 ring-slate-200',
    };
    // Lunas: ungu, supaya beda dari Aktif/Lancar (hijau)
    $gaya = (string) $nilai === 'Lunas' ? 'background:#F5F3FF;color:#6D28D9;--tw-ring-color:#DDD6FE' : null;
    if ($gaya) { $warna = ''; }
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset '.$warna]) }} @if ($gaya) style="{{ $gaya }}" @endif>{{ $slot->isEmpty() ? $nilai : $slot }}</span>
