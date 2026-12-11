<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data penyaluran pinjaman (master data). Setiap penyaluran otomatis dibuatkan jurnal;
 * kolom id_jurnal kosong berarti jurnalnya belum dibuat dan bisa di-generate dari menu Jurnal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penyaluran', function (Blueprint $table) {
            $table->id();
            $table->string('no_kontrak', 30)->unique();
            $table->foreign('no_kontrak')->references('no_kontrak')->on('kontrak')->cascadeOnUpdate();
            $table->date('tanggal');
            $table->decimal('jumlah', 18, 2);
            $table->string('rekening_sumber', 20);
            $table->foreign('rekening_sumber')->references('kode')->on('akun')->cascadeOnUpdate();
            $table->string('bank_tujuan', 30)->default('BRI');
            $table->string('no_rekening_tujuan', 30)->nullable();
            $table->string('atas_nama', 100)->nullable();
            $table->string('no_referensi', 60)->nullable();
            $table->string('keterangan')->nullable();
            $table->foreignId('id_jurnal')->nullable()->unique()->constrained('jurnal')->nullOnDelete();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penyaluran');
    }
};
