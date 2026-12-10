<?php

namespace App\Enums;

enum StatusKolektibilitas: string
{
    case Lancar = 'Lancar';
    case KurangLancar = 'Kurang Lancar';
    case Diragukan = 'Diragukan';
    case Macet = 'Macet';

    /**
     * Warna badge sesuai design system (Lancar hijau, Kurang Lancar kuning,
     * Diragukan oranye, Macet merah INTI).
     */
    public function warnaBadge(): string
    {
        return match ($this) {
            self::Lancar => 'emerald',
            self::KurangLancar => 'amber',
            self::Diragukan => 'orange',
            self::Macet => 'red',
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
