<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jaminan', function (Blueprint $table) {
            $table->id('id_jaminan');
            $table->string('no_kontrak', 20);
            $table->date('tanggal_masuk');
            $table->string('jenis_jaminan', 100);
            $table->string('jaminan', 255);
            $table->text('keterangan')->nullable();
            $table->string('tempat_simpan', 150)->nullable();
            $table->string('alamat_simpan', 255)->nullable();
            $table->date('tanggal_pengambilan')->nullable();
            $table->text('keterangan_pengambilan')->nullable();
            $table->timestamps();

            $table->foreign('no_kontrak')->references('no_kontrak')->on('kontrak_pinjaman')->restrictOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jaminan');
    }
};
