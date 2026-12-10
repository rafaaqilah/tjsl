<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom ERD: id_survey, id_proposal, tanggal_survey, nama_petugas_survey, keterangan, usulan_pinjaman.
 * Nama tabel dan kolom memakai ejaan baku "survei" sesuai daftar tabel Tahap 1.
 * nama_petugas_survei_2 ditambahkan karena UR lama mencatat dua petugas survei.
 * Relasi Proposal 1 — 0..1 Survei dijaga unique pada id_proposal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survei', function (Blueprint $table) {
            $table->string('id_survei', 20)->primary();
            $table->string('id_proposal', 20)->unique();
            $table->date('tanggal_survei');
            $table->string('nama_petugas_survei', 150);
            $table->string('nama_petugas_survei_2', 150)->nullable();
            $table->text('keterangan')->nullable();
            $table->decimal('usulan_pinjaman', 18, 2);
            $table->timestamps();

            $table->foreign('id_proposal')->references('id_proposal')->on('proposal')->restrictOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survei');
    }
};
