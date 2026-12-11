@props(['nilai'])
@php
    $warna = match ((string) $nilai) {
        'Lancar', 'Diterima', 'Lunas', 'Layak', 'Ditanggapi', 'Aktif', 'Dikontrakkan', 'Dikembalikan' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'Kurang Lancar', 'Menunggu', 'Disurvei', 'Baru', 'Disimpan' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'Diragukan', 'Diajukan' => 'bg-orange-50 text-orange-700 ring-orange-200',
        'Macet', 'Ditolak', 'Tidak Layak', 'Nonaktif', 'Hapus Buku' => 'bg-inti-50 text-inti-700 ring-inti-200',
        'Angsuran', 'Penyaluran', 'Otomatis' => 'bg-navy-50 text-navy-700 ring-navy-200',
        default => 'bg-slate-100 text-slate-700 ring-slate-200',
    };
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset '.$warna]) }}>{{ $slot->isEmpty() ? $nilai : $slot }}</span>
