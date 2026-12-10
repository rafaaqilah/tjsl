<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom class diagram: id_saldo, kode_rekening, periode, saldo.
 * periode berformat YYYY-MM (saldo pada awal bulan tersebut).
 * saldo bernilai positif menurut saldo normal akunnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saldo_awal', function (Blueprint $table) {
            $table->id('id_saldo');
            $table->string('kode_rekening', 20);
            $table->char('periode', 7);
            $table->decimal('saldo', 18, 2)->default(0);
            $table->timestamps();

            $table->foreign('kode_rekening')->references('kode_rekening')->on('coa')->restrictOnDelete()->cascadeOnUpdate();
            $table->unique(['kode_rekening', 'periode']);
            $table->index('periode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saldo_awal');
    }
};
