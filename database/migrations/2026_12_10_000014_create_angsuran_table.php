<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom ERD/class diagram: id_angsuran, id_konfirmasi, no_kontrak, no_bukti, tanggal, pokok, jasa,
 * jumlah, pembayaran_bank, status_identifikasi, keterangan.
 * id_jadwal dari ERD diganti tabel alokasi_angsuran karena satu pembayaran bisa menutup
 * beberapa jadwal (PRD Temuan 4).
 *
 * Pencegahan pencatatan ganda:
 * - id_konfirmasi unique   : satu konfirmasi paling banyak menjadi satu angsuran
 * - referensi_mutasi unique: satu mutasi VA paling banyak dipakai satu kali (PRD Temuan 2 dan 3)
 * - no_bukti unique        : satu angsuran satu jurnal penerimaan
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('angsuran', function (Blueprint $table) {
            $table->id('id_angsuran');
            $table->string('no_kontrak', 20);
            $table->unsignedBigInteger('id_konfirmasi')->nullable()->unique();
            $table->string('no_bukti', 30)->nullable()->unique();
            $table->enum('sumber', ['Konfirmasi', 'Manual']);
            $table->date('tanggal');
            $table->decimal('pokok', 18, 2)->default(0);
            $table->decimal('jasa', 18, 2)->default(0);
            $table->decimal('lebih_bayar', 18, 2)->default(0);
            $table->decimal('jumlah', 18, 2);
            $table->string('pembayaran_bank', 100)->nullable();
            $table->string('referensi_mutasi', 100)->unique();
            $table->date('tanggal_mutasi');
            $table->enum('status_identifikasi', ['Teridentifikasi', 'Belum Teridentifikasi'])->default('Teridentifikasi');
            $table->string('keterangan', 255)->nullable();
            $table->unsignedBigInteger('dicatat_oleh')->nullable();
            $table->timestamps();

            $table->foreign('no_kontrak')->references('no_kontrak')->on('kontrak_pinjaman')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_konfirmasi')->references('id_konfirmasi')->on('konfirmasi_pembayaran')->restrictOnDelete();
            $table->foreign('no_bukti')->references('no_bukti')->on('jurnal_umum')->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('dicatat_oleh')->references('id_user')->on('users')->nullOnDelete();
            $table->index(['no_kontrak', 'tanggal']);
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('angsuran');
    }
};
