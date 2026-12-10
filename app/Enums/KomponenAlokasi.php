<?php

namespace App\Enums;

enum KomponenAlokasi: string
{
    case Jasa = 'jasa';
    case Pokok = 'pokok';

    /**
     * @return array<int, string>
     */
    public static function nilai(): array
    {
        return array_map(fn (self $k) => $k->value, self::cases());
    }
}
