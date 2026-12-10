<?php

namespace App\Enums;

enum SumberJurnal: string
{
    case Manual = 'Manual';
    case Penyaluran = 'Penyaluran';
    case Angsuran = 'Angsuran';

    public function otomatis(): bool
    {
        return $this !== self::Manual;
    }

    /**
     * @return array<int, string>
     */
    public static function nilai(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
