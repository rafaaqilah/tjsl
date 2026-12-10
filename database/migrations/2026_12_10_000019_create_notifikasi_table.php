<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rancangan belum ada di ERD/class diagram (PRD: [USULAN]).
 * Satu baris per penerima. Badge = jumlah baris dengan dibaca_pada NULL milik user yang login,
 * dibaca lewat polling (wire:poll), tanpa WebSocket.
 * Unique (id_user, tipe, referensi_id) mencegah notifikasi ganda untuk konfirmasi yang sama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id('id_notifikasi');
            $table->unsignedBigInteger('id_user');
            $table->string('tipe', 50);
            $table->string('judul', 150);
            $table->string('pesan', 255);
            $table->string('referensi_id', 30)->nullable();
            $table->string('url', 255)->nullable();
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamps();

            $table->foreign('id_user')->references('id_user')->on('users')->cascadeOnDelete();
            $table->unique(['id_user', 'tipe', 'referensi_id'], 'notifikasi_unik');
            $table->index(['id_user', 'dibaca_pada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};
