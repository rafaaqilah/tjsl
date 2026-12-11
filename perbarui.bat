@echo off
REM ============================================================
REM  Perbarui SI TJSL ke versi "database minimal, 1 menu 1 file"
REM  Jalankan dari folder C:\xampp\htdocs\tjsl SETELAH isi zip diekstrak ke folder ini.
REM  PERINGATAN: database si_tjsl dikosongkan dan diisi ulang data contoh ILUSTRASI.
REM ============================================================
cd /d "%~dp0"

echo Menghapus file versi lama yang sudah tidak dipakai...
for %%D in (app\Domain app\Enums app\Exceptions app\Livewire app\Policies app\Services app\Http\Requests app\Http\Controllers\Tjsl app\Http\Controllers\Mitra app\Http\Controllers\Admin app\Http\Controllers\Auth resources\views\tjsl resources\views\mitra resources\views\admin resources\views\auth resources\views\livewire resources\views\components\field) do (
    if exist "%%D" rmdir /s /q "%%D"
)
for %%F in (app\Support\MenuTjsl.php app\Http\Controllers\BuktiPembayaranController.php app\Http\Controllers\PortalController.php app\Http\Middleware\PastikanAkunAktif.php app\Http\Middleware\WajibGantiPassword.php config\permission.php database\migrations\0001_01_01_000002_create_jobs_table.php database\factories\UserFactory.php) do (
    if exist "%%F" del /q "%%F"
)
del /q database\migrations\2026_12_10_*.php 2>nul
for %%F in (AlokasiAngsuran Angsuran Coa JadwalPembayaran Jaminan JurnalDetail JurnalUmum Kolektibilitas KonfirmasiPembayaran KontrakPinjaman KritikSaran MitraBinaan Notifikasi Penyaluran Proposal SaldoAwal SuratTagih Survei User) do (
    if exist "app\Models\%%F.php" del /q "app\Models\%%F.php"
)
if exist database\factories rmdir /s /q database\factories
for %%F in (CoaSeeder KolektibilitasSeeder KritikSaranSeeder MitraBinaanSeeder PenggunaInternalSeeder PeranSeeder SaldoAwalSeeder TransaksiAngsuranSeeder) do (
    if exist "database\seeders\%%F.php" del /q "database\seeders\%%F.php"
)
for %%F in (AlurPengajuanTest AutentikasiTest DataIlustrasi ExampleTest HalamanTjslTest KonfirmasiPembayaranTest LaporanKeuanganTest NotifikasiDanKolektibilitasTest SiklusAkuntansiTest VerifikasiKonfirmasiTest) do (
    if exist "tests\Feature\%%F.php" del /q "tests\Feature\%%F.php"
)
if exist tests\Unit\KalkulatorDomainTest.php del /q tests\Unit\KalkulatorDomainTest.php
for %%F in (angka badge filter flash kartu-piutang kosong laporan stat tabel tanggal uang) do (
    if exist "resources\views\components\%%F.blade.php" del /q "resources\views\components\%%F.blade.php"
)
if exist resources\views\components\layouts\tjsl.blade.php del /q resources\views\components\layouts\tjsl.blade.php
if exist resources\views\components\layouts\tamu.blade.php del /q resources\views\components\layouts\tamu.blade.php
if exist bootstrap\cache\packages.php del /q bootstrap\cache\packages.php
if exist bootstrap\cache\services.php del /q bootstrap\cache\services.php

echo Memuat ulang daftar class (model dalam satu file)...
call composer dump-autoload
if errorlevel 1 goto gagal

php artisan optimize:clear
php artisan migrate:fresh --seed --force
if errorlevel 1 goto gagal

echo.
echo Selesai. Buka http://localhost/tjsl/public atau jalankan: php artisan serve
echo Login contoh: ops01 / akt01 / manager01 / admin01, mitra: 6001, 6002, 6004
echo Kata sandi contoh: Ilustrasi#2026 (wajib diganti saat login pertama)
pause
exit /b 0

:gagal
echo.
echo GAGAL. Salin pesan di atas dan kirimkan.
pause
exit /b 1
