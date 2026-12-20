<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AkunMitraController;
use App\Http\Controllers\BukuBesarController;
use App\Http\Controllers\CicilanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JaminanController;
use App\Http\Controllers\JurnalController;
use App\Http\Controllers\KartuPiutangController;
use App\Http\Controllers\KolektibilitasController;
use App\Http\Controllers\KontrakController;
use App\Http\Controllers\KritikSaranController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MasukController;
use App\Http\Controllers\MitraBinaanController;
use App\Http\Controllers\NeracaSaldoController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PenyaluranController;
use App\Http\Controllers\PenyisihanController;
use App\Http\Controllers\PortalMitraController;
use App\Http\Controllers\ProposalController;
use App\Http\Controllers\RekapPenerimaanController;
use App\Http\Controllers\SurveiController;
use App\Http\Controllers\TagihanController;
use App\Http\Controllers\VerifikasiController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

$ops = User::OPERASIONAL;
$akt = User::AKUNTANSI;
$mgr = User::MANAGER;
$adm = User::ADMIN;
$internal = "akses:{$ops},{$akt},{$mgr},{$adm}";

// Masuk, keluar, ganti kata sandi
Route::get('/', [MasukController::class, 'beranda'])->name('beranda');
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [MasukController::class, 'formMasuk'])->name('login');
    Route::post('/masuk', [MasukController::class, 'masuk'])->name('masuk');
});
Route::post('/keluar', [MasukController::class, 'keluar'])->middleware('auth')->name('keluar');
Route::middleware('akses')->group(function () {
    Route::get('/ganti-sandi', [MasukController::class, 'formGantiSandi'])->name('ganti-sandi');
    Route::put('/ganti-sandi', [MasukController::class, 'gantiSandi'])->name('ganti-sandi.simpan');
});

// Login Portal Mitra Binaan (khusus Mitra Binaan, username = nomor kontrak)
Route::middleware('guest')->prefix('mitra')->name('portal.')->group(function () {
    Route::get('/login', [MasukController::class, 'formMasukMitra'])->name('login');
    Route::post('/login', [MasukController::class, 'masukMitra'])->name('login.kirim');
});
Route::get('/mitra/lupa-sandi', [MasukController::class, 'lupaSandiMitra'])->name('portal.lupa');

// Portal Mitra Binaan
Route::middleware('akses:'.User::MITRA)->prefix('mitra')->name('portal.')->group(function () {
    Route::redirect('/', '/mitra/beranda');
    Route::get('/beranda', [PortalMitraController::class, 'beranda'])->name('index');
    Route::get('/konfirmasi', [PortalMitraController::class, 'konfirmasi'])->name('konfirmasi');
    Route::post('/konfirmasi', [PortalMitraController::class, 'kirimKonfirmasi'])->name('konfirmasi.kirim');
    Route::get('/kartu-piutang', [PortalMitraController::class, 'kartu'])->name('kartu');
    Route::get('/kritik-saran', [PortalMitraController::class, 'kritik'])->name('kritik');
    Route::post('/kritik-saran', [PortalMitraController::class, 'kirimKritik'])->name('kritik.kirim');
    Route::get('/bukti/{konfirmasi}', [PortalMitraController::class, 'bukti'])->name('bukti');
});

// Portal Unit TJSL: semua petugas
Route::middleware($internal)->group(function () {
    Route::get('/badge', [DashboardController::class, 'badge'])->name('badge');
});

// Dashboard: semua petugas (Manager mendapat dashboard ringkasan khusus)
Route::get('/dashboard', [DashboardController::class, 'index'])->middleware($internal)->name('dashboard');

// Kritik & saran, akun mitra: Staf Operasional, Staf Akuntansi, Admin
Route::middleware("akses:{$ops},{$akt},{$adm}")->group(function () {
    Route::get('/kritik-saran', [KritikSaranController::class, 'index'])->name('kritik-saran');
    Route::get('/akun-mitra', [AkunMitraController::class, 'index'])->name('akun-mitra');
});

// Laporan (hanya lihat): Staf Operasional, Staf Akuntansi, Manager
Route::middleware("akses:{$ops},{$akt},{$mgr}")->group(function () {
    Route::get('/jurnal', [JurnalController::class, 'index'])->name('jurnal');
    Route::get('/kartu-piutang', [KartuPiutangController::class, 'index'])->name('kartu-piutang');
    Route::get('/tagihan/bukti/{bukti}', [TagihanController::class, 'lihatBukti'])->whereNumber('bukti')->name('tagihan.bukti.lihat');
    Route::get('/buku-besar', [BukuBesarController::class, 'index'])->name('buku-besar');
    Route::get('/neraca-saldo', [NeracaSaldoController::class, 'index'])->name('neraca-saldo');
    Route::get('/rekap-penerimaan', [RekapPenerimaanController::class, 'index'])->name('rekap-penerimaan');

    Route::prefix('laporan')->name('laporan')->controller(LaporanController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('/posisi-keuangan', 'posisi')->name('.posisi');
        Route::get('/aktivitas', 'aktivitas')->name('.aktivitas');
        Route::get('/arus-kas', 'arusKas')->name('.arus-kas');
        Route::get('/kinerja', 'kinerja')->name('.kinerja');
        Route::get('/calk', 'calk')->name('.calk');
        Route::get('/kolektibilitas', 'kolektibilitas')->name('.kolektibilitas');
    });
});

// Lihat data master dan transaksi: Staf Operasional, Staf Akuntansi
Route::middleware("akses:{$ops},{$akt}")->group(function () {
    Route::get('/mitra-binaan', [MitraBinaanController::class, 'index'])->name('mitra');
    Route::get('/mitra-binaan/{kontrak}/lihat', [MitraBinaanController::class, 'lihat'])->name('mitra.lihat');
    Route::get('/proposal', [ProposalController::class, 'index'])->name('proposal');
    Route::get('/proposal/{proposal}/lihat', [ProposalController::class, 'lihat'])->whereNumber('proposal')->name('proposal.lihat');
    Route::get('/survei', [SurveiController::class, 'index'])->name('survei');
    Route::get('/kontrak', [KontrakController::class, 'index'])->name('kontrak');
    Route::get('/kontrak/{kontrak}/lihat', [KontrakController::class, 'lihat'])->name('kontrak.lihat');
    Route::get('/jaminan', [JaminanController::class, 'index'])->name('jaminan');
    Route::get('/jaminan/{jaminan}/lihat', [JaminanController::class, 'lihat'])->whereNumber('jaminan')->name('jaminan.lihat');
    Route::get('/cicilan', [CicilanController::class, 'index'])->name('cicilan');
    Route::get('/cicilan/rincian', [CicilanController::class, 'rincian'])->name('cicilan.rincian');
    Route::get('/akun', [AkunController::class, 'index'])->name('akun');
    Route::get('/penyaluran', [PenyaluranController::class, 'index'])->name('penyaluran');
    Route::get('/penyaluran/{penyaluran}/lihat', [PenyaluranController::class, 'lihat'])->whereNumber('penyaluran')->name('penyaluran.lihat');
    Route::get('/penyaluran/{penyaluran}/bukti', [PenyaluranController::class, 'bukti'])->whereNumber('penyaluran')->name('penyaluran.bukti');
    Route::get('/verifikasi', [VerifikasiController::class, 'index'])->name('verifikasi');
    Route::get('/verifikasi/{konfirmasi}/bukti', [VerifikasiController::class, 'bukti'])->name('verifikasi.bukti');
    Route::get('/kolektibilitas', [KolektibilitasController::class, 'index'])->name('kolektibilitas');
    Route::get('/kolektibilitas/{kontrak}', [KolektibilitasController::class, 'lihat'])->name('kolektibilitas.lihat');
    Route::get('/tagihan', [TagihanController::class, 'index'])->name('tagihan');
    Route::get('/penyisihan', [PenyisihanController::class, 'index'])->name('penyisihan');
    Route::get('/penyisihan/kertas-kerja', [PenyisihanController::class, 'kertasKerja'])->name('penyisihan.kertas-kerja');
    Route::get('/tagihan/{surat}/cetak', [TagihanController::class, 'cetak'])->name('tagihan.cetak');
});

// Entry oleh Staf Operasional
Route::middleware("akses:{$ops}")->group(function () {
    Route::get('/mitra-binaan/tambah', [MitraBinaanController::class, 'tambah'])->name('mitra.tambah');
    Route::get('/mitra-binaan/{kontrak}/ubah', [MitraBinaanController::class, 'ubahForm'])->name('mitra.edit');
    Route::get('/proposal/tambah', [ProposalController::class, 'tambah'])->name('proposal.tambah');
    Route::get('/survei/tambah', [SurveiController::class, 'tambah'])->name('survei.tambah');
    Route::get('/kontrak/tambah', [KontrakController::class, 'tambah'])->name('kontrak.tambah');
    Route::get('/kontrak/{kontrak}/ubah', [KontrakController::class, 'ubahForm'])->name('kontrak.edit');
    Route::get('/jaminan/tambah', [JaminanController::class, 'tambah'])->name('jaminan.tambah');
    Route::get('/jaminan/{jaminan}/ubah', [JaminanController::class, 'ubahForm'])->whereNumber('jaminan')->name('jaminan.edit');
    Route::post('/jaminan/{jaminan}/ubah', [JaminanController::class, 'ubah'])->whereNumber('jaminan')->name('jaminan.ubah');
    Route::get('/tagihan/{kontrak}/catat', [TagihanController::class, 'formCatat'])->name('tagihan.form');
    Route::get('/kritik-saran/{kritik}/tanggapi', [KritikSaranController::class, 'formTanggapi'])->name('kritik-saran.form');
    Route::post('/kontrak', [KontrakController::class, 'simpan'])->name('kontrak.simpan');
    Route::post('/mitra-binaan', [KontrakController::class, 'simpan'])->name('mitra.simpan'); // alamat lama, tetap berfungsi
    Route::put('/mitra-binaan/{kontrak}', [MitraBinaanController::class, 'ubah'])->name('mitra.ubah');
    Route::post('/proposal', [ProposalController::class, 'simpan'])->name('proposal.simpan');
    Route::get('/proposal/{proposal}/ubah', [ProposalController::class, 'ubahForm'])->whereNumber('proposal')->name('proposal.edit');
    Route::post('/proposal/{proposal}/ubah', [ProposalController::class, 'ubah'])->whereNumber('proposal')->name('proposal.ubah');
    Route::get('/proposal/{proposal}/keputusan', [ProposalController::class, 'keputusanForm'])->whereNumber('proposal')->name('proposal.keputusan');
    Route::post('/proposal/{proposal}/keputusan', [ProposalController::class, 'keputusan'])->whereNumber('proposal')->name('proposal.keputusan.simpan');
    Route::post('/survei', [SurveiController::class, 'simpan'])->name('survei.simpan');
    Route::put('/kontrak/{kontrak}', [KontrakController::class, 'ubah'])->name('kontrak.ubah');
    Route::post('/jaminan', [JaminanController::class, 'simpan'])->name('jaminan.simpan');
    Route::put('/jaminan/{jaminan}/kembali', [JaminanController::class, 'kembalikan'])->name('jaminan.kembali');
    Route::post('/verifikasi/{konfirmasi}/terima', [VerifikasiController::class, 'terima'])->name('verifikasi.terima');
    Route::post('/verifikasi/{konfirmasi}/tolak', [VerifikasiController::class, 'tolak'])->name('verifikasi.tolak');
    Route::put('/kritik-saran/{kritik}', [KritikSaranController::class, 'tanggapi'])->name('kritik-saran.tanggapi');
    Route::post('/tagihan/catat', [TagihanController::class, 'catat'])->name('tagihan.catat');
    Route::post('/tagihan/{penagihan}/bukti', [TagihanController::class, 'unggahBukti'])->whereNumber('penagihan')->name('tagihan.bukti.unggah');
    Route::post('/tagihan/surat', [TagihanController::class, 'terbitkan'])->name('tagihan.surat');
});

// Akun login Mitra Binaan: Staf Operasional dan Admin
Route::middleware("akses:{$ops},{$adm}")->group(function () {
    Route::post('/akun-mitra/semua', [AkunMitraController::class, 'buatSemua'])->name('akun-mitra.semua');
    Route::post('/akun-mitra/{kontrak}', [AkunMitraController::class, 'buat'])->name('akun-mitra.buat');
    Route::put('/akun-mitra/{pengguna}/reset', [AkunMitraController::class, 'reset'])->name('akun-mitra.reset');
    Route::put('/akun-mitra/{pengguna}/status', [AkunMitraController::class, 'status'])->name('akun-mitra.status');
});


// Entry cicilan, penyaluran, dan jurnal (input sendiri + generate): Staf Operasional dan Staf Akuntansi
Route::middleware("akses:{$ops},{$akt}")->group(function () {
    Route::get('/cicilan/tambah', [CicilanController::class, 'tambah'])->name('cicilan.tambah');
    Route::get('/penyisihan/tambah', [PenyisihanController::class, 'tambah'])->name('penyisihan.tambah');
    Route::post('/penyisihan', [PenyisihanController::class, 'simpan'])->name('penyisihan.simpan');
    Route::get('/penyaluran/tambah', [PenyaluranController::class, 'tambah'])->name('penyaluran.tambah');
    Route::get('/jurnal/tambah', [JurnalController::class, 'tambah'])->name('jurnal.tambah');
    Route::get('/akun/tambah', [AkunController::class, 'tambah'])->name('akun.tambah');
    Route::get('/akun/{akun}/ubah', [AkunController::class, 'ubahForm'])->name('akun.edit');
    Route::post('/cicilan', [CicilanController::class, 'simpan'])->name('cicilan.simpan');
    Route::get('/cicilan/{jurnal}/ubah', [CicilanController::class, 'ubahForm'])->whereNumber('jurnal')->name('cicilan.edit');
    Route::put('/cicilan/{jurnal}', [CicilanController::class, 'ubah'])->whereNumber('jurnal')->name('cicilan.ubah');
    Route::post('/penyaluran', [PenyaluranController::class, 'simpan'])->name('penyaluran.simpan');
    Route::post('/jurnal', [JurnalController::class, 'simpan'])->name('jurnal.simpan');
    Route::post('/akun', [AkunController::class, 'simpan'])->name('akun.simpan');
});

// Daftar akun: Staf Akuntansi
Route::middleware("akses:{$akt}")->group(function () {
});

// Pengguna Tim TJSL: Admin
Route::middleware("akses:{$adm}")->group(function () {
    Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna');
    Route::get('/pengguna/tambah', [PenggunaController::class, 'tambah'])->name('pengguna.tambah');
    Route::post('/pengguna', [PenggunaController::class, 'simpan'])->name('pengguna.simpan');
    Route::put('/pengguna/{pengguna}/status', [PenggunaController::class, 'ubahStatus'])->name('pengguna.status');
    Route::put('/pengguna/{pengguna}/reset', [PenggunaController::class, 'resetSandi'])->name('pengguna.reset');
});
