<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\KonfirmasiPembayaran;
use App\Models\User;

class KonfirmasiPembayaranPolicy
{
    /**
     * Bukti pembayaran: pemilik konfirmasi, atau Staf Operasional / Staf Akuntansi / Manager.
     */
    public function lihatBukti(User $user, KonfirmasiPembayaran $konfirmasi): bool
    {
        if ($user->adalahMitra()) {
            return $user->id_mitra !== null && $user->id_mitra === $konfirmasi->id_mitra;
        }

        return $user->hasAnyRole([
            Peran::StafOperasional->value,
            Peran::StafAkuntansi->value,
            Peran::Manager->value,
        ]);
    }

    /**
     * Terima/Tolak hanya oleh Staf Operasional (PRD 3.2).
     */
    public function verifikasi(User $user, KonfirmasiPembayaran $konfirmasi): bool
    {
        return $user->hasRole(Peran::StafOperasional->value);
    }
}
