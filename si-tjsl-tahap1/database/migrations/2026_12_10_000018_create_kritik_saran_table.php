<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rancangan belum ada di ERD/class diagram (PRD: [USULAN]).
 * Mitra mengirim, Staf Operasional menanggapi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kritik_saran', function (Blueprint $table) {
            $table->id('id_kritik_saran');
            $table->string('id_mitra', 20);
            $table->unsignedBigInteger('id_user');
            $table->enum('jenis', ['Kritik', 'Saran']);
            $table->string('judul', 150);
            $table->text('isi');
            $table->enum('status', ['Baru', 'Ditanggapi'])->default('Baru');
            $table->text('tanggapan')->nullable();
            $table->unsignedBigInteger('ditanggapi_oleh')->nullable();
            $table->timestamp('ditanggapi_pada')->nullable();
            $table->timestamps();

            $table->foreign('id_mitra')->references('id_mitra')->on('mitra_binaan')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_user')->references('id_user')->on('users')->restrictOnDelete();
            $table->foreign('ditanggapi_oleh')->references('id_user')->on('users')->nullOnDelete();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kritik_saran');
    }
};
