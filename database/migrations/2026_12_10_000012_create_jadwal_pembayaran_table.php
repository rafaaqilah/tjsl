<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom ERD/class diagram: id_jadwal, no_kontrak, no, tanggal_jatuh_tempo, pokok, jasa, jumlah.
 * Tambahan dari PRD Temuan 4: pokok_terbayar, jasa_terbayar, status_jadwal.
 * Unique (no_kontrak, no) mencegah jadwal ganda untuk kontrak yang sama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_pembayaran', function (Blueprint $table) {
            $table->id('id_jadwal');
            $table->string('no_kontrak', 20);
            $table->unsignedSmallInteger('no');
            $table->date('tanggal_jatuh_tempo');
            $table->decimal('pokok', 18, 2);
            $table->decimal('jasa', 18, 2);
            $table->decimal('jumlah', 18, 2);
            $table->decimal('pokok_terbayar', 18, 2)->default(0);
            $table->decimal('jasa_terbayar', 18, 2)->default(0);
            $table->enum('status_jadwal', ['Belum Dibayar', 'Sebagian', 'Lunas'])->default('Belum Dibayar');
            $table->timestamps();

            $table->foreign('no_kontrak')->references('no_kontrak')->on('kontrak_pinjaman')->restrictOnDelete()->cascadeOnUpdate();
            $table->unique(['no_kontrak', 'no']);
            $table->index(['tanggal_jatuh_tempo', 'status_jadwal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_pembayaran');
    }
};
