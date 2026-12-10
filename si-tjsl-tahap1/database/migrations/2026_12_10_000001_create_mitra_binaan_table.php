<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mitra_binaan', function (Blueprint $table) {
            $table->string('id_mitra', 20)->primary();
            $table->string('nama_pemilik', 150);
            $table->string('nama_perusahaan', 150)->nullable();
            $table->string('alamat_rumah', 255)->nullable();
            $table->string('alamat_usaha', 255)->nullable();
            $table->string('lokasi', 100)->nullable()->index();
            $table->string('sektor_usaha', 100)->index();
            $table->string('no_telp', 30)->nullable();
            $table->string('no_ktp', 20)->unique();
            $table->date('mulai_usaha')->nullable();
            $table->string('status_binaan', 30)->default('Aktif');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mitra_binaan');
    }
};
