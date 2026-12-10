<?php

namespace App\Enums;

enum StatusJadwal: string
{
    case BelumDibayar = 'Belum Dibayar';
    case Sebagian = 'Sebagian';
    case Lunas = 'Lunas';

    /**
     * @return array<int, string>
     */
    public static function nilai(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
