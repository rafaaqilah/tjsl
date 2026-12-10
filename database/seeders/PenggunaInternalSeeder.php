<?php

namespace Database\Seeders;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun internal Unit TJSL (ILUSTRASI). Kata sandi diambil dari SEED_PASSWORD di .env
 * dan setiap akun wajib mengganti kata sandi saat login pertama (PRD Temuan 9).
 */
class PenggunaInternalSeeder extends Seeder
{
    public function run(): void
    {
        $sandi = (string) env('SEED_PASSWORD', 'Ilustrasi#2026');

        $akun = [
            ['username' => 'ops01', 'nama' => 'Staf Operasional (Ilustrasi)', 'peran' => Peran::StafOperasional],
            ['username' => 'akt01', 'nama' => 'Staf Akuntansi (Ilustrasi)', 'peran' => Peran::StafAkuntansi],
            ['username' => 'manager01', 'nama' => 'Manager TJSL (Ilustrasi)', 'peran' => Peran::Manager],
            ['username' => 'admin01', 'nama' => 'Admin Sistem (Ilustrasi)', 'peran' => Peran::Admin],
        ];

        foreach ($akun as $a) {
            $user = User::firstOrCreate(
                ['username' => $a['username']],
                [
                    'nama' => $a['nama'],
                    'password' => $sandi,
                    'aktif' => true,
                    'harus_ganti_password' => true,
                ],
            );

            $user->syncRoles([$a['peran']->value]);
        }
    }
}
