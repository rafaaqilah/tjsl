<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel baru dari PRD Temuan 4: rincian alokasi satu angsuran ke banyak jadwal.
 * Composite unique (id_angsuran, id_jadwal, komponen) mencegah double-posting
 * komponen yang sama dari satu angsuran ke jadwal yang sama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alokasi_angsuran', function (Blueprint $table) {
            $table->id('id_alokasi');
            $table->unsignedBigInteger('id_angsuran');
            $table->unsignedBigInteger('id_jadwal');
            $table->enum('komponen', ['jasa', 'pokok']);
            $table->enum('kategori', ['tunggakan', 'berjalan', 'dimuka']);
            $table->decimal('nominal', 18, 2);
            $table->timestamps();

            $table->foreign('id_angsuran')->references('id_angsuran')->on('angsuran')->restrictOnDelete();
            $table->foreign('id_jadwal')->references('id_jadwal')->on('jadwal_pembayaran')->restrictOnDelete();
            $table->unique(['id_angsuran', 'id_jadwal', 'komponen'], 'alokasi_angsuran_unik');
            $table->index(['id_jadwal', 'komponen']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alokasi_angsuran');
    }
};
