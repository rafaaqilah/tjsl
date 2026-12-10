<?php

namespace App\Enums;

/**
 * Posisi jadwal saat dialokasi:
 * - tunggakan : jadwal jatuh tempo sebelum jadwal berjalan dan belum lunas
 * - berjalan  : jadwal bulan pembayaran (atau jadwal belum lunas terdekat)
 * - dimuka    : jadwal setelah jadwal berjalan (hasil lebih bayar)
 */
enum KategoriAlokasi: string
{
    case Tunggakan = 'tunggakan';
    case Berjalan = 'berjalan';
    case Dimuka = 'dimuka';

    /**
     * @return array<int, string>
     */
    public static function nilai(): array
    {
        return array_map(fn (self $k) => $k->value, self::cases());
    }
}
