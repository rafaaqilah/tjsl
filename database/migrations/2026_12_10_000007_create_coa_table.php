<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom ERD: kode_rekening, nama_rekening, kelompok_akun, saldo_normal.
 * Tambahan untuk Laporan Arus Kas (PRD 4.4): is_kas_setara_kas dan aktivitas_arus_kas.
 * catatan dipakai untuk menandai akun ILUSTRASI dari seeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coa', function (Blueprint $table) {
            $table->string('kode_rekening', 20)->primary();
            $table->string('nama_rekening', 150);
            $table->enum('kelompok_akun', ['Aset', 'Liabilitas', 'Aset Neto', 'Pendapatan', 'Beban']);
            $table->enum('saldo_normal', ['D', 'K']);
            $table->boolean('is_kas_setara_kas')->default(false);
            $table->enum('aktivitas_arus_kas', ['Operasi', 'Investasi', 'Pendanaan'])->nullable();
            $table->boolean('aktif')->default(true);
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->index('kelompok_akun');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coa');
    }
};
