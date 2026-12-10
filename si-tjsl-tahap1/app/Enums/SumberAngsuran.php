<?php

namespace App\Enums;

/**
 * Jalur lahirnya angsuran (PRD Temuan 3):
 * - Konfirmasi : dari konfirmasi mitra yang Diterima Staf Operasional
 * - Manual     : dicatat Staf Operasional untuk transfer VA tanpa konfirmasi mitra,
 *                wajib dengan referensi mutasi
 */
enum SumberAngsuran: string
{
    case Konfirmasi = 'Konfirmasi';
    case Manual = 'Manual';

    /**
     * @return array<int, string>
     */
    public static function nilai(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
