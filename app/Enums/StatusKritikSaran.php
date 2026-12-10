<?php

namespace App\Enums;

enum StatusKritikSaran: string
{
    case Baru = 'Baru';
    case Ditanggapi = 'Ditanggapi';

    /**
     * @return array<int, string>
     */
    public static function nilai(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
