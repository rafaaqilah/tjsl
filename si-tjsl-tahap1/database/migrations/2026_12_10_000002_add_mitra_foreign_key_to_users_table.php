<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Relasi User 0..1 — 1 MitraBinaan (ERD: "memiliki").
 * Unique pada users.id_mitra (dibuat di migration users) menjaga satu mitra satu akun.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('id_mitra')
                ->references('id_mitra')->on('mitra_binaan')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['id_mitra']);
        });
    }
};
