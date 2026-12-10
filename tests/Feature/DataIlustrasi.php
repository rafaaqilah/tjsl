<?php

namespace Tests\Feature;

use App\Models\KonfirmasiPembayaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

/**
 * Menyiapkan database uji dengan seeder ilustrasi Tahap 1 (3 mitra, transaksi, kolektibilitas).
 * Disk bukti dipalsukan agar pengujian tidak menulis ke storage/app/private.
 * Semua akun dibuat tidak wajib ganti sandi agar pengujian langsung masuk ke fitur.
 */
trait DataIlustrasi
{
    use RefreshDatabase;

    protected function siapkanDataIlustrasi(): void
    {
        Storage::fake((string) config('tjsl.bukti_pembayaran.disk'));
        $this->seed();
        User::query()->update(['harus_ganti_password' => false]);
    }

    protected function pengguna(string $username): User
    {
        return User::query()->where('username', $username)->firstOrFail();
    }

    protected function konfirmasiMenungguTedi(): KonfirmasiPembayaran
    {
        return KonfirmasiPembayaran::query()
            ->where('id_mitra', 'MB-0002')
            ->menungguVerifikasi()
            ->firstOrFail();
    }
}
