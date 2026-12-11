<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambahan tahap 2: catatan penagihan (WhatsApp, telepon, kunjungan, surat tagih)
 * dan rincian konfirmasi pembayaran dari Portal Mitra.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penagihan', function (Blueprint $table) {
            $table->id();
            $table->string('no_kontrak', 30);
            $table->foreign('no_kontrak')->references('no_kontrak')->on('kontrak')->cascadeOnUpdate();
            $table->date('tanggal')->index();
            $table->string('cara', 20)->index();
            $table->string('nomor_surat', 40)->nullable()->unique();
            $table->unsignedTinyInteger('surat_ke')->nullable();
            $table->decimal('tunggakan', 18, 2)->default(0);
            $table->unsignedInteger('telat')->default(0);
            $table->string('kolektibilitas', 20)->nullable();
            $table->string('hasil')->nullable();
            $table->date('janji_bayar')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['no_kontrak', 'tanggal']);
        });

        Schema::table('konfirmasi', function (Blueprint $table) {
            $table->unsignedSmallInteger('angsuran_ke')->nullable()->after('id_user');
            $table->string('bank_pengirim', 30)->nullable()->after('nama_pengirim');
            $table->string('catatan')->nullable()->after('bank_pengirim');
        });
    }

    public function down(): void
    {
        Schema::table('konfirmasi', fn (Blueprint $table) => $table->dropColumn(['angsuran_ke', 'bank_pengirim', 'catatan']));
        Schema::dropIfExists('penagihan');
    }
};
