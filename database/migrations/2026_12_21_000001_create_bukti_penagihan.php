<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bukti penagihan (tangkapan layar WhatsApp/telepon, foto kunjungan, scan surat tagih).
 * Tabel baru; kolom tabel penagihan tidak diubah. File disimpan di disk privat "penagihan".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bukti_penagihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_penagihan')->constrained('penagihan')->cascadeOnDelete();
            $table->string('nama_file');
            $table->string('path');
            $table->string('mime', 100);
            $table->unsignedInteger('ukuran');
            $table->foreignId('diunggah_oleh')->nullable()->constrained('users');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bukti_penagihan');
    }
};
