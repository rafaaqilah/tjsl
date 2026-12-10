<?php

namespace Database\Seeders;

use App\Enums\StatusKritikSaran;
use App\Models\KritikSaran;
use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Database\Seeder;

class KritikSaranSeeder extends Seeder
{
    public function run(NotifikasiService $notifikasi): void
    {
        $ops = User::where('username', 'ops01')->firstOrFail();
        $neni = User::where('username', 'PK5089')->firstOrFail();
        $dasep = User::where('username', 'PK5112')->firstOrFail();

        KritikSaran::firstOrCreate(
            ['id_mitra' => $neni->id_mitra, 'judul' => 'Pengingat jatuh tempo'],
            [
                'id_user' => $neni->id_user,
                'jenis' => 'Saran',
                'isi' => 'Ilustrasi: mohon ada pengingat beberapa hari sebelum jatuh tempo.',
                'status' => StatusKritikSaran::Ditanggapi->value,
                'tanggapan' => 'Ilustrasi: terima kasih, masukan dicatat untuk pengembangan berikutnya.',
                'ditanggapi_oleh' => $ops->id_user,
                'ditanggapi_pada' => '2026-09-15 09:00:00',
            ],
        );

        $baru = KritikSaran::firstOrCreate(
            ['id_mitra' => $dasep->id_mitra, 'judul' => 'Status konfirmasi lama berubah'],
            [
                'id_user' => $dasep->id_user,
                'jenis' => 'Kritik',
                'isi' => 'Ilustrasi: status konfirmasi saya baru berubah dua hari setelah transfer.',
                'status' => StatusKritikSaran::Baru->value,
            ],
        );

        $notifikasi->kritikSaranBaru($baru);
    }
}
