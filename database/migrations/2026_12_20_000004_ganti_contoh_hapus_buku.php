<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh CTH-08 tidak lagi berstatus "Hapus Buku": dikembalikan ke Aktif (piutang macet biasa).
 * Hanya mengubah kontrak contoh CTH-08 yang dibuat DataContohSeeder (catatan berisi "ILUSTRASI").
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('kontrak')
            ->where('no_kontrak', 'CTH-08')
            ->where('status', 'Hapus Buku')
            ->where('catatan', 'like', '%ILUSTRASI%')
            ->update(['status' => 'Aktif', 'catatan' => null]);
    }

    public function down(): void
    {
        // tidak dikembalikan
    }
};
