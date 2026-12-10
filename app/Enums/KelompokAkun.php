<?php

namespace App\Enums;

/**
 * Kelompok akun untuk laporan SAK EP entitas berorientasi nonlaba
 * (Laporan Posisi Keuangan dan Laporan Aktivitas).
 */
enum KelompokAkun: string
{
    case Aset = 'Aset';
    case Liabilitas = 'Liabilitas';
    case AsetNeto = 'Aset Neto';
    case Pendapatan = 'Pendapatan';
    case Beban = 'Beban';

    public function saldoNormalBawaan(): string
    {
        return match ($this) {
            self::Aset, self::Beban => 'D',
            self::Liabilitas, self::AsetNeto, self::Pendapatan => 'K',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function nilai(): array
    {
        return array_map(fn (self $k) => $k->value, self::cases());
    }
}
