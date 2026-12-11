<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kata sandi sementara terbaru akun Mitra Binaan (disimpan terenkripsi) agar tetap bisa dilihat
 * Staf Operasional di menu Akun Mitra Binaan sampai mitra menggantinya sendiri.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'sandi_sementara')) {
            Schema::table('users', fn (Blueprint $table) => $table->text('sandi_sementara')->nullable()->after('harus_ganti_password'));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'sandi_sementara')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('sandi_sementara'));
        }
    }
};
