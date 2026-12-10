<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom ERD/class diagram: id_penyaluran, no_kontrak, no_bukti, no_bg, atas_nama, no_rekening,
 * bank_tujuan, tanggal_transfer.
 * Tambahan: jumlah (nominal yang ditransfer; ERD belum memuatnya) dan dicatat_oleh.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penyaluran', function (Blueprint $table) {
            $table->id('id_penyaluran');
            $table->string('no_kontrak', 20);
            $table->string('no_bukti', 30)->nullable()->unique();
            $table->string('no_bg', 50)->nullable();
            $table->string('atas_nama', 150);
            $table->string('no_rekening', 50);
            $table->string('bank_tujuan', 100);
            $table->date('tanggal_transfer');
            $table->decimal('jumlah', 18, 2);
            $table->unsignedBigInteger('dicatat_oleh')->nullable();
            $table->timestamps();

            $table->foreign('no_kontrak')->references('no_kontrak')->on('kontrak_pinjaman')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('no_bukti')->references('no_bukti')->on('jurnal_umum')->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('dicatat_oleh')->references('id_user')->on('users')->nullOnDelete();
            $table->index('tanggal_transfer');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penyaluran');
    }
};
