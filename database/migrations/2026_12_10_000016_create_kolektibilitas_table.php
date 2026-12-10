<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom ERD/class diagram: id_kolektibilitas, no_kontrak, bulan, tahun, kewajiban, cicilan, tunggakan,
 * telat, status_kolek, saldo_pinjaman, saldo_jasa, jumlah_saldo.
 * Satu baris = posisi satu kontrak pada akhir satu bulan (snapshot), unique (no_kontrak, tahun, bulan).
 * Tambahan dari PRD Temuan 7: status_sistem (hasil hitung), alasan_penetapan dan ditetapkan_oleh
 * (bila Staf Akuntansi menetapkan status berbeda dari hasil sistem), jumlah_jadwal_tertunggak,
 * tindakan_penagihan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kolektibilitas', function (Blueprint $table) {
            $table->id('id_kolektibilitas');
            $table->string('no_kontrak', 20);
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->decimal('kewajiban', 18, 2)->default(0);
            $table->decimal('cicilan', 18, 2)->default(0);
            $table->decimal('tunggakan', 18, 2)->default(0);
            $table->unsignedSmallInteger('jumlah_jadwal_tertunggak')->default(0);
            $table->unsignedInteger('telat')->default(0)->comment('hari keterlambatan jadwal tertua yang belum lunas');
            $table->decimal('saldo_pinjaman', 18, 2)->default(0);
            $table->decimal('saldo_jasa', 18, 2)->default(0);
            $table->decimal('jumlah_saldo', 18, 2)->default(0);
            $table->enum('status_sistem', ['Lancar', 'Kurang Lancar', 'Diragukan', 'Macet']);
            $table->enum('status_kolek', ['Lancar', 'Kurang Lancar', 'Diragukan', 'Macet']);
            $table->string('tindakan_penagihan', 30)->nullable();
            $table->text('alasan_penetapan')->nullable();
            $table->unsignedBigInteger('ditetapkan_oleh')->nullable();
            $table->timestamps();

            $table->foreign('no_kontrak')->references('no_kontrak')->on('kontrak_pinjaman')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('ditetapkan_oleh')->references('id_user')->on('users')->nullOnDelete();
            $table->unique(['no_kontrak', 'tahun', 'bulan']);
            $table->index(['tahun', 'bulan', 'status_kolek']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kolektibilitas');
    }
};
