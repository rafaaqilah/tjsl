<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom ERD/class diagram: no_kontrak, id_mitra, tanggal_realisasi, tanggal_mulai_cicil,
 * tanggal_jatuh_tempo, pinjaman, jasa_pinjaman, persen_jasa, lama_angsuran, cicilan_per_bulan,
 * tahun_salur, no_virtual_account, kel_kondite, tanggal_mutasi_bermasalah.
 * Tambahan: id_proposal (jejak asal kontrak) dan status_kontrak (Aktif/Lunas).
 * no_virtual_account unique: satu VA satu kontrak (PRD Temuan 10, [ISI] bila VA per mitra).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kontrak_pinjaman', function (Blueprint $table) {
            $table->string('no_kontrak', 20)->primary();
            $table->string('id_mitra', 20);
            $table->string('id_proposal', 20)->nullable()->unique();
            $table->date('tanggal_realisasi');
            $table->date('tanggal_mulai_cicil');
            $table->date('tanggal_jatuh_tempo');
            $table->decimal('pinjaman', 18, 2);
            $table->decimal('jasa_pinjaman', 18, 2);
            $table->decimal('persen_jasa', 5, 2);
            $table->unsignedSmallInteger('lama_angsuran');
            $table->decimal('cicilan_per_bulan', 18, 2);
            $table->unsignedSmallInteger('tahun_salur');
            $table->string('no_virtual_account', 30)->nullable()->unique();
            $table->string('kel_kondite', 30)->default('Normal');
            $table->date('tanggal_mutasi_bermasalah')->nullable();
            $table->enum('status_kontrak', ['Aktif', 'Lunas'])->default('Aktif');
            $table->timestamps();

            $table->foreign('id_mitra')->references('id_mitra')->on('mitra_binaan')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_proposal')->references('id_proposal')->on('proposal')->nullOnDelete()->cascadeOnUpdate();
            $table->index(['id_mitra', 'status_kontrak']);
            $table->index('tahun_salur');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontrak_pinjaman');
    }
};
