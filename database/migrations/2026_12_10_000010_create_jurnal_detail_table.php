<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Detail jurnal (class diagram: DetailJurnal id_detail, no_bukti, kode_rekening, debet, kredit, deskripsi).
 * Keseimbangan total debet = total kredit dijaga di JurnalService dalam satu transaksi database.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jurnal_detail', function (Blueprint $table) {
            $table->id('id_detail');
            $table->string('no_bukti', 30);
            $table->string('kode_rekening', 20);
            $table->decimal('debet', 18, 2)->default(0);
            $table->decimal('kredit', 18, 2)->default(0);
            $table->string('deskripsi', 255)->nullable();
            $table->timestamps();

            $table->foreign('no_bukti')->references('no_bukti')->on('jurnal_umum')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('kode_rekening')->references('kode_rekening')->on('coa')->restrictOnDelete()->cascadeOnUpdate();
            $table->index(['kode_rekening', 'no_bukti']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jurnal_detail');
    }
};
