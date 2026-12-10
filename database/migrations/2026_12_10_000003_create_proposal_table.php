<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom ERD: id_proposal, id_mitra, tanggal_masuk, status_proposal, jumlah_pengajuan.
 * Tambahan dari PRD Temuan 8 (tempat menyimpan penilaian kelayakan Manager):
 * hasil_kelayakan, catatan_kelayakan, dinilai_oleh, dinilai_pada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proposal', function (Blueprint $table) {
            $table->string('id_proposal', 20)->primary();
            $table->string('id_mitra', 20);
            $table->date('tanggal_masuk');
            $table->enum('status_proposal', ['Diajukan', 'Disurvei', 'Layak', 'Tidak Layak'])->default('Diajukan');
            $table->decimal('jumlah_pengajuan', 18, 2);
            $table->enum('hasil_kelayakan', ['Layak', 'Tidak Layak'])->nullable();
            $table->text('catatan_kelayakan')->nullable();
            $table->unsignedBigInteger('dinilai_oleh')->nullable();
            $table->timestamp('dinilai_pada')->nullable();
            $table->timestamps();

            $table->foreign('id_mitra')->references('id_mitra')->on('mitra_binaan')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('dinilai_oleh')->references('id_user')->on('users')->nullOnDelete();
            $table->index(['status_proposal', 'tanggal_masuk']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proposal');
    }
};
