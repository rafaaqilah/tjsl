<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menggantikan migration users bawaan Laravel 11.
 * Kolom mengikuti ERD/class diagram (id_user, id_mitra, username, password).
 * Role disimpan lewat spatie/laravel-permission (tabel roles & model_has_roles),
 * bukan kolom users.role, agar hanya ada satu sumber kebenaran untuk hak akses.
 * Kunci asing id_mitra ditambahkan di migration 2026_12_10_000002 setelah tabel mitra_binaan ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id('id_user');
            $table->string('id_mitra', 20)->nullable()->unique();
            $table->string('username', 50)->unique();
            $table->string('nama', 150);
            $table->string('email', 150)->nullable()->unique();
            $table->string('password');
            $table->boolean('aktif')->default(true);
            $table->boolean('harus_ganti_password')->default(true);
            $table->timestamp('login_terakhir_pada')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
