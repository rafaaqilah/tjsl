<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi data mitra (hanya MENAMBAH kolom, data lama tetap):
 *  - proposal : alamat_usaha (kolom "alamat" = alamat rumah)
 *  - survei   : petugas_2 (petugas survei kedua), mulai_usaha
 *  - kontrak  : alamat_usaha, mulai_usaha, tanggal_realisasi (kosong = otomatis dari tanggal penyaluran)
 *  - jaminan  : tempat_simpan, alamat_jaminan
 * Jalankan dengan: php artisan migrate   (BUKAN migrate:fresh)
 */
return new class extends Migration
{
    private array $kolom = [
        'proposal' => [['alamat_usaha', 'string', 'alamat']],
        'survei' => [['petugas_2', 'string', 'petugas'], ['mulai_usaha', 'date', 'omzet_bulanan']],
        'kontrak' => [['alamat_usaha', 'string', 'alamat'], ['mulai_usaha', 'date', 'sektor'], ['tanggal_realisasi', 'date', 'tanggal_kontrak']],
        'jaminan' => [['tempat_simpan', 'string', 'tanggal_kembali'], ['alamat_jaminan', 'string', 'tempat_simpan']],
    ];

    public function up(): void
    {
        foreach ($this->kolom as $tabel => $daftar) {
            foreach ($daftar as [$nama, $jenis, $setelah]) {
                if (Schema::hasColumn($tabel, $nama)) {
                    continue;
                }
                Schema::table($tabel, function (Blueprint $t) use ($nama, $jenis, $setelah) {
                    ($jenis === 'date' ? $t->date($nama) : $t->string($nama, 255))->nullable()->after($setelah);
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->kolom as $tabel => $daftar) {
            foreach (array_reverse($daftar) as [$nama]) {
                if (Schema::hasColumn($tabel, $nama)) {
                    Schema::table($tabel, fn (Blueprint $t) => $t->dropColumn($nama));
                }
            }
        }
    }
};
