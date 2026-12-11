<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hasil kertas kerja aging: saldo alokasi penyisihan piutang Mitra Binaan per sektor pada suatu tanggal.
 * Selisih dengan saldo sebelumnya dijurnal otomatis (Beban Penyisihan / Alokasi Penyisihan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penyisihan', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->index();
            $table->string('sektor', 30);
            $table->decimal('nilai', 18, 2);
            $table->foreignId('id_jurnal')->nullable()->constrained('jurnal')->nullOnDelete();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users');
            $table->timestamps();
            $table->unique(['tanggal', 'sektor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penyisihan');
    }
};
