<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\KontrakPinjaman;
use App\Models\User;

class KontrakPinjamanPolicy
{
    /**
     * Kartu piutang: mitra pemilik kontrak, atau Staf Operasional / Staf Akuntansi / Manager.
     */
    public function lihatKartuPiutang(User $user, KontrakPinjaman $kontrak): bool
    {
        if ($user->adalahMitra()) {
            return $user->id_mitra !== null && $user->id_mitra === $kontrak->id_mitra;
        }

        return $user->hasAnyRole([
            Peran::StafOperasional->value,
            Peran::StafAkuntansi->value,
            Peran::Manager->value,
        ]);
    }
}
