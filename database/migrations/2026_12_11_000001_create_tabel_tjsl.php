<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Seluruh tabel SI TJSL dalam satu migrasi.
 * Data mitra disimpan langsung di tabel kontrak (satu baris per nomor kontrak).
 * Kartu piutang dihitung dari jurnal, sehingga cicilan dan jurnal memakai satu sumber.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akun', function (Blueprint $table) {
            $table->string('kode', 20)->primary();
            $table->string('nama', 150);
            $table->string('golongan', 40);
            $table->char('posisi', 1);
            $table->boolean('kas')->default(false);
            $table->boolean('aktif')->default(true);
        });

        Schema::create('proposal', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 20)->unique();
            $table->date('tanggal');
            $table->string('nama', 100);
            $table->string('nama_usaha', 150)->nullable();
            $table->string('no_ktp', 20)->nullable();
            $table->string('no_telp', 20)->nullable();
            $table->string('alamat')->nullable();
            $table->string('provinsi', 40);
            $table->string('kabupaten', 60);
            $table->string('sektor', 30);
            $table->string('jenis', 10)->default('Baru');
            $table->decimal('nilai_pengajuan', 18, 2);
            $table->string('status', 20)->default('Diajukan')->index();
            $table->text('catatan_kelayakan')->nullable();
            $table->foreignId('dinilai_oleh')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('survei', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_proposal')->constrained('proposal')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('petugas', 100);
            $table->decimal('omzet_bulanan', 18, 2)->nullable();
            $table->string('rekomendasi', 20);
            $table->decimal('nilai_rekomendasi', 18, 2)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('kontrak', function (Blueprint $table) {
            $table->string('no_kontrak', 30)->primary();
            $table->string('nama_mitra', 100);
            $table->string('nama_usaha', 150)->nullable();
            $table->string('no_ktp', 20)->nullable();
            $table->string('no_telp', 20)->nullable();
            $table->string('alamat')->nullable();
            $table->string('provinsi', 40)->index();
            $table->string('kabupaten', 60)->index();
            $table->string('sektor', 30)->index();
            $table->foreignId('id_proposal')->nullable()->constrained('proposal')->nullOnDelete();
            $table->date('tanggal_kontrak');
            $table->date('mulai_cicil');
            $table->unsignedSmallInteger('lama_bulan');
            $table->decimal('pinjaman', 18, 2);
            $table->decimal('persen_jasa', 5, 2);
            $table->decimal('jasa', 18, 2);
            $table->decimal('angsuran_bulanan', 18, 2);
            $table->decimal('jasa_dibayar_awal', 18, 2)->default(0);
            $table->string('no_briva', 30)->nullable();
            $table->string('status', 20)->default('Aktif')->index();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('jaminan', function (Blueprint $table) {
            $table->id();
            $table->string('no_kontrak', 30);
            $table->foreign('no_kontrak')->references('no_kontrak')->on('kontrak')->cascadeOnUpdate();
            $table->string('jenis', 50);
            $table->string('nomor_dokumen', 80)->nullable();
            $table->string('atas_nama', 100)->nullable();
            $table->decimal('nilai_taksiran', 18, 2)->nullable();
            $table->date('tanggal_terima');
            $table->date('tanggal_kembali')->nullable();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('jurnal', function (Blueprint $table) {
            $table->id();
            $table->string('no_bukti', 30)->unique();
            $table->date('tanggal')->index();
            $table->string('jenis', 20)->index();
            $table->string('no_kontrak', 30)->nullable()->index();
            $table->foreign('no_kontrak')->references('no_kontrak')->on('kontrak')->cascadeOnUpdate();
            $table->string('keterangan');
            $table->boolean('otomatis')->default(false);
            $table->string('referensi', 80)->nullable()->unique();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('jurnal_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_jurnal')->constrained('jurnal')->cascadeOnDelete();
            $table->string('kode_akun', 20);
            $table->foreign('kode_akun')->references('kode')->on('akun')->cascadeOnUpdate();
            $table->decimal('debet', 18, 2)->default(0);
            $table->decimal('kredit', 18, 2)->default(0);
            $table->index(['kode_akun', 'id_jurnal']);
        });

        Schema::create('konfirmasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_user')->constrained('users');
            $table->date('tanggal_bayar');
            $table->decimal('jumlah', 18, 2);
            $table->string('nama_pengirim', 100)->nullable();
            $table->string('file_bukti');
            $table->string('status', 20)->default('Menunggu')->index();
            $table->string('alasan_tolak')->nullable();
            $table->foreignId('id_jurnal')->nullable()->unique()->constrained('jurnal');
            $table->uuid('token')->unique();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('kritik_saran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_user')->constrained('users');
            $table->text('isi');
            $table->string('status', 20)->default('Baru')->index();
            $table->text('tanggapan')->nullable();
            $table->foreignId('ditanggapi_oleh')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('no_kontrak')->references('no_kontrak')->on('kontrak')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropForeign(['no_kontrak']));
        foreach (['kritik_saran', 'konfirmasi', 'jurnal_detail', 'jurnal', 'jaminan', 'kontrak', 'survei', 'proposal', 'akun'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
