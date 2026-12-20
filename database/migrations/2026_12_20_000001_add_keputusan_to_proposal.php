<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keputusan seleksi proposal dipisah dari survei.
 * Alur: Menunggu Survei (Diajukan) → Sudah Disurvei (Disurvei) → Diterima / Ditolak (keputusan Manager,
 * dicatat staf) → kontrak dibuat (Dikontrakkan, tetap tampil "Diterima").
 *
 * - Menambah kolom tanggal_keputusan dan nilai_disetujui (data lama tidak dihapus).
 * - Proposal lama berstatus Layak / Tidak Layak yang BELUM dibuatkan kontrak dikembalikan ke
 *   "Disurvei" agar keputusannya dicatat ulang satu per satu. Yang sudah punya kontrak tetap.
 * Jalankan dengan: php artisan migrate   (BUKAN migrate:fresh)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proposal', function (Blueprint $table) {
            if (! Schema::hasColumn('proposal', 'tanggal_keputusan')) {
                $table->date('tanggal_keputusan')->nullable()->after('status');
            }
            if (! Schema::hasColumn('proposal', 'nilai_disetujui')) {
                $table->decimal('nilai_disetujui', 18, 2)->nullable()->after('tanggal_keputusan');
            }
        });

        $punyaKontrak = DB::table('kontrak')->whereNotNull('id_proposal')->pluck('id_proposal');
        DB::table('proposal')->whereIn('id', $punyaKontrak)->whereIn('status', ['Layak', 'Tidak Layak'])->update(['status' => 'Dikontrakkan']);
        DB::table('proposal')->whereNotIn('id', $punyaKontrak)->whereIn('status', ['Layak', 'Tidak Layak'])->update(['status' => 'Disurvei']);
    }

    public function down(): void
    {
        Schema::table('proposal', function (Blueprint $table) {
            foreach (['nilai_disetujui', 'tanggal_keputusan'] as $kolom) {
                if (Schema::hasColumn('proposal', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
