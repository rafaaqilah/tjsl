<?php

namespace App\Enums;

/**
 * Nama role (spatie/laravel-permission). Nilai string dipakai sebagai nama role di tabel roles.
 */
enum Peran: string
{
    case MitraBinaan = 'Mitra Binaan';
    case StafOperasional = 'Staf Operasional';
    case StafAkuntansi = 'Staf Akuntansi';
    case Manager = 'Manager';
    case Admin = 'Admin';

    public function portal(): string
    {
        return $this === self::MitraBinaan ? 'mitra' : 'tjsl';
    }

    /**
     * @return array<int, string>
     */
    public static function nilai(): array
    {
        return array_map(fn (self $p) => $p->value, self::cases());
    }
}
