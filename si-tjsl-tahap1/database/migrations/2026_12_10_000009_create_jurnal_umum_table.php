<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Model jurnal kepala–detail (PRD Temuan 5, mengikuti class diagram "Akuntansi dan Pelaporan").
 * Kepala: no_bukti, tanggal, nilai, grup, uraian (sesuai UR lama: No Bukti, Tanggal, Nilai, Grup, Uraian).
 * sumber_tipe + sumber_id unique mencegah satu penyaluran/angsuran terjurnal dua kali.
 * Jurnal manual memiliki sumber_id NULL sehingga tidak terkena batasan unique.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jurnal_umum', function (Blueprint $table) {
            $table->string('no_bukti', 30)->primary();
            $table->date('tanggal');
            $table->decimal('nilai', 18, 2);
            $table->string('grup', 50)->nullable();
            $table->string('uraian', 255);
            $table->enum('sumber_tipe', ['Manual', 'Penyaluran', 'Angsuran'])->default('Manual');
            $table->string('sumber_id', 30)->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();

            $table->foreign('dibuat_oleh')->references('id_user')->on('users')->nullOnDelete();
            $table->unique(['sumber_tipe', 'sumber_id']);
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jurnal_umum');
    }
};
