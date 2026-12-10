<?php

namespace App\Enums;

/**
 * Siklus status konfirmasi pembayaran (PRD Temuan 11).
 * Konfirmasi yang Ditolak tidak diubah lagi; mitra mengirim konfirmasi baru.
 */
enum StatusVerifikasi: string
{
    case MenungguVerifikasi = 'Menunggu Verifikasi';
    case Diterima = 'Diterima';
    case Ditolak = 'Ditolak';

    public function warnaBadge(): string
    {
        return match ($this) {
            self::MenungguVerifikasi => 'amber',
            self::Diterima => 'emerald',
            self::Ditolak => 'red',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function nilai(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
