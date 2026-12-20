<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bukti transfer penyaluran dana (gambar PNG/JPG, opsional). Hanya MENAMBAH satu kolom:
 * data penyaluran yang sudah ada tidak berubah (kolomnya kosong).
 * Jalankan dengan: php artisan migrate   (BUKAN migrate:fresh)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('penyaluran', 'file_bukti')) {
            Schema::table('penyaluran', fn (Blueprint $table) => $table->string('file_bukti')->nullable()->after('no_referensi'));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('penyaluran', 'file_bukti')) {
            Schema::table('penyaluran', fn (Blueprint $table) => $table->dropColumn('file_bukti'));
        }
    }
};
