<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Entry Cicilan versi baru:
 * - jurnal: nomor angsuran, jenis bayar (Angsuran / Koreksi / Pembalik), tautan ke cicilan yang dikoreksi,
 *   dan nomor referensi/mutasi bank (polos, untuk pengecekan nomor ganda).
 * - jejak_audit: siapa, kapan, alasan, data sebelum dan sesudah untuk setiap koreksi.
 * Data lama tidak diubah: kolom baru boleh kosong (dianggap "Angsuran").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jurnal', function (Blueprint $table) {
            $table->unsignedSmallInteger('no_angsuran')->nullable()->after('no_kontrak');
            $table->string('bayar', 10)->nullable()->after('no_angsuran');
            $table->unsignedBigInteger('id_koreksi')->nullable()->after('bayar')->index();
            $table->string('no_referensi', 60)->nullable()->after('referensi')->index();
        });

        Schema::create('jejak_audit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_pengguna')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 60);
            $table->string('no_kontrak', 30)->nullable()->index();
            $table->string('tabel', 40);
            $table->unsignedBigInteger('id_data')->nullable();
            $table->string('alasan', 255)->nullable();
            $table->json('data_sebelum')->nullable();
            $table->json('data_sesudah')->nullable();
            $table->string('alamat_ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jejak_audit');
        Schema::table('jurnal', function (Blueprint $table) {
            $table->dropIndex(['id_koreksi']);
            $table->dropIndex(['no_referensi']);
            $table->dropColumn(['no_angsuran', 'bayar', 'id_koreksi', 'no_referensi']);
        });
    }
};
