<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keputusan tetap: tabel ini TIDAK memakai no_kontrak.
 * Pemilik konfirmasi diturunkan dari sesi login (id_user -> id_mitra), bukan diketik mitra.
 * Kontrak ditentukan Staf Operasional saat verifikasi dan disimpan di tabel angsuran
 * (PRD Temuan 1).
 *
 * Kolom ERD: id_konfirmasi, tanggal, jumlah, pembayaran_bank, bukti_transfer, status_verifikasi.
 * Tambahan:
 * - id_mitra, id_user           : pemilik dan pengirim (dari sesi)
 * - bukti_mime, bukti_ukuran    : hasil validasi unggahan (jpg/png/pdf, maks. 2 MB)
 * - token_kirim (unique)        : kunci idempotensi anti double-submit dari form mitra
 * - alasan_penolakan            : wajib bila Ditolak
 * - referensi_mutasi (unique), tanggal_mutasi : jejak pencocokan mutasi VA (PRD Temuan 2)
 * - diverifikasi_oleh, diverifikasi_pada
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('konfirmasi_pembayaran', function (Blueprint $table) {
            $table->id('id_konfirmasi');
            $table->string('id_mitra', 20);
            $table->unsignedBigInteger('id_user');
            $table->date('tanggal');
            $table->decimal('jumlah', 18, 2);
            $table->string('pembayaran_bank', 100);
            $table->string('bukti_transfer', 255);
            $table->string('bukti_mime', 50);
            $table->unsignedInteger('bukti_ukuran');
            $table->uuid('token_kirim')->unique();
            $table->enum('status_verifikasi', ['Menunggu Verifikasi', 'Diterima', 'Ditolak'])->default('Menunggu Verifikasi');
            $table->text('alasan_penolakan')->nullable();
            $table->string('referensi_mutasi', 100)->nullable()->unique();
            $table->date('tanggal_mutasi')->nullable();
            $table->unsignedBigInteger('diverifikasi_oleh')->nullable();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->timestamps();

            $table->foreign('id_mitra')->references('id_mitra')->on('mitra_binaan')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_user')->references('id_user')->on('users')->restrictOnDelete();
            $table->foreign('diverifikasi_oleh')->references('id_user')->on('users')->nullOnDelete();
            $table->index(['status_verifikasi', 'created_at']);
            $table->index(['id_mitra', 'status_verifikasi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konfirmasi_pembayaran');
    }
};
