<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom ERD/class diagram: no_surat, no_kontrak, kewajiban, jumlah_cicilan, tunggakan, tahun.
 * Relasi ERD Kolektibilitas "mendasari" Surat Tagih: id_kolektibilitas (nullable).
 * Tambahan: tanggal_surat, dibuat_oleh.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_tagih', function (Blueprint $table) {
            $table->string('no_surat', 50)->primary();
            $table->string('no_kontrak', 20);
            $table->unsignedBigInteger('id_kolektibilitas')->nullable();
            $table->date('tanggal_surat');
            $table->decimal('kewajiban', 18, 2);
            $table->decimal('jumlah_cicilan', 18, 2);
            $table->decimal('tunggakan', 18, 2);
            $table->unsignedSmallInteger('tahun');
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();

            $table->foreign('no_kontrak')->references('no_kontrak')->on('kontrak_pinjaman')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_kolektibilitas')->references('id_kolektibilitas')->on('kolektibilitas')->nullOnDelete();
            $table->foreign('dibuat_oleh')->references('id_user')->on('users')->nullOnDelete();
            $table->index(['no_kontrak', 'tanggal_surat']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_tagih');
    }
};
