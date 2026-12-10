<?php

use App\Enums\Peran;
use App\Http\Controllers\Auth\GantiPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BuktiPembayaranController;
use App\Http\Controllers\Mitra\BerandaController;
use App\Http\Controllers\Mitra\KartuPiutangController as MitraKartuPiutangController;
use App\Http\Controllers\Mitra\KonfirmasiPembayaranController;
use App\Http\Controllers\Mitra\KritikSaranController as MitraKritikSaranController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\Tjsl\AngsuranController;
use App\Http\Controllers\Tjsl\DashboardController;
use App\Http\Controllers\Tjsl\KartuPiutangController as TjslKartuPiutangController;
use App\Http\Controllers\Tjsl\KolektibilitasController;
use App\Http\Controllers\Tjsl\KritikSaranController as TjslKritikSaranController;
use App\Http\Controllers\Tjsl\NotifikasiController;
use App\Http\Controllers\Tjsl\PenilaianKelayakanController;
use App\Http\Controllers\Tjsl\PenyaluranController;
use App\Http\Controllers\Tjsl\SuratTagihController;
use App\Http\Controllers\Tjsl\VerifikasiKonfirmasiController;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\RoleMiddleware;

$ops = Peran::StafOperasional->value;
$akt = Peran::StafAkuntansi->value;
$mgr = Peran::Manager->value;
$adm = Peran::Admin->value;
$mitra = Peran::MitraBinaan->value;

Route::get('/', fn () => auth()->check() ? redirect()->route('portal') : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/ganti-password', [GantiPasswordController::class, 'edit'])->name('password.edit');
    Route::put('/ganti-password', [GantiPasswordController::class, 'update'])->name('password.update');
});

Route::middleware(['auth', 'akun.aktif', 'wajib.ganti.sandi'])->group(function () use ($ops, $akt, $mgr, $adm, $mitra) {

    Route::get('/portal', PortalController::class)->name('portal');

    // Unduh bukti pembayaran: hak akses diperiksa KonfirmasiPembayaranPolicy::lihatBukti
    Route::get('/bukti-pembayaran/{konfirmasi}', [BuktiPembayaranController::class, 'show'])
        ->name('bukti-pembayaran.show');

    /*
    |--------------------------------------------------------------------------
    | Portal Mitra Binaan
    |--------------------------------------------------------------------------
    */
    Route::prefix('mitra')->name('mitra.')->middleware(RoleMiddleware::using($mitra))->group(function () {
        Route::get('/', BerandaController::class)->name('beranda');

        Route::get('/konfirmasi', [KonfirmasiPembayaranController::class, 'index'])->name('konfirmasi.index');
        Route::get('/konfirmasi/buat', [KonfirmasiPembayaranController::class, 'create'])->name('konfirmasi.create');
        Route::post('/konfirmasi', [KonfirmasiPembayaranController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('konfirmasi.store');

        Route::get('/kartu-piutang', MitraKartuPiutangController::class)->name('kartu-piutang');

        Route::get('/kritik-saran', [MitraKritikSaranController::class, 'index'])->name('kritik-saran.index');
        Route::post('/kritik-saran', [MitraKritikSaranController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('kritik-saran.store');
    });

    /*
    |--------------------------------------------------------------------------
    | Portal Unit TJSL
    |--------------------------------------------------------------------------
    */
    Route::prefix('tjsl')->name('tjsl.')->group(function () use ($ops, $akt, $mgr, $adm) {

        Route::middleware(RoleMiddleware::using([$ops, $akt, $mgr, $adm]))->group(function () {
            Route::get('/dashboard', DashboardController::class)->name('dashboard');

            Route::get('/notifikasi/ringkas', [NotifikasiController::class, 'ringkas'])->name('notifikasi.ringkas');
            Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');
            Route::post('/notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'baca'])->name('notifikasi.baca');
        });

        // Lihat data (Staf Operasional, Staf Akuntansi, Manager view only)
        Route::middleware(RoleMiddleware::using([$ops, $akt, $mgr]))->group(function () {
            Route::get('/kartu-piutang', [TjslKartuPiutangController::class, 'index'])->name('kartu-piutang.index');
            Route::get('/kartu-piutang/{kontrak}', [TjslKartuPiutangController::class, 'show'])->name('kartu-piutang.show');

            Route::get('/angsuran', [AngsuranController::class, 'index'])->name('angsuran.index');
            Route::get('/kolektibilitas', [KolektibilitasController::class, 'index'])->name('kolektibilitas.index');
            Route::get('/penyaluran', [PenyaluranController::class, 'index'])->name('penyaluran.index');
            Route::get('/surat-tagih', [SuratTagihController::class, 'index'])->name('surat-tagih.index');
            Route::get('/verifikasi', [VerifikasiKonfirmasiController::class, 'index'])->name('verifikasi.index');
            Route::get('/verifikasi/{konfirmasi}', [VerifikasiKonfirmasiController::class, 'show'])->name('verifikasi.show');
        });

        // Staf Operasional
        Route::middleware(RoleMiddleware::using($ops))->group(function () {
            Route::post('/verifikasi/{konfirmasi}/terima', [VerifikasiKonfirmasiController::class, 'terima'])->name('verifikasi.terima');
            Route::post('/verifikasi/{konfirmasi}/tolak', [VerifikasiKonfirmasiController::class, 'tolak'])->name('verifikasi.tolak');

            Route::get('/angsuran/manual', [AngsuranController::class, 'create'])->name('angsuran.create');
            Route::post('/angsuran/manual', [AngsuranController::class, 'store'])->name('angsuran.store');

            Route::post('/surat-tagih', [SuratTagihController::class, 'store'])->name('surat-tagih.store');

            Route::get('/kritik-saran', [TjslKritikSaranController::class, 'index'])->name('kritik-saran.index');
            Route::put('/kritik-saran/{kritikSaran}', [TjslKritikSaranController::class, 'tanggapi'])->name('kritik-saran.tanggapi');
        });

        // Staf Akuntansi
        Route::middleware(RoleMiddleware::using($akt))->group(function () {
            Route::get('/penyaluran/buat', [PenyaluranController::class, 'create'])->name('penyaluran.create');
            Route::post('/penyaluran', [PenyaluranController::class, 'store'])->name('penyaluran.store');

            Route::post('/kolektibilitas/hitung', [KolektibilitasController::class, 'hitung'])->name('kolektibilitas.hitung');
            Route::put('/kolektibilitas/{kolektibilitas}', [KolektibilitasController::class, 'tetapkan'])->name('kolektibilitas.tetapkan');
        });

        // Manager: penilaian kelayakan (PRD Temuan 8, menunggu keputusan pengguna)
        Route::middleware(RoleMiddleware::using($mgr))->group(function () {
            Route::get('/kelayakan', [PenilaianKelayakanController::class, 'index'])->name('kelayakan.index');
            Route::put('/kelayakan/{proposal}', [PenilaianKelayakanController::class, 'store'])->name('kelayakan.store');
        });
    });
});
