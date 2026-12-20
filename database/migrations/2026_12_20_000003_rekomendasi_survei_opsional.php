<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Field "Rekomendasi petugas" dan "Omzet per bulan" dihapus dari form survei.
 * Kolom tetap disimpan (data lama aman), rekomendasi dibuat boleh kosong.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('survei', function (Blueprint $table) {
            $table->string('rekomendasi', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Sengaja tidak dikembalikan ke NOT NULL agar survei baru (tanpa rekomendasi) tidak rusak.
    }
};
