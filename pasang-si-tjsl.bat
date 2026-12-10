@echo off
setlocal
rem ==========================================================================
rem  Pemasang SI TJSL Tahap 1 untuk XAMPP (Windows)
rem  Skrip ini memasang Laravel 12 LANGSUNG di folder tempat skrip ini berada
rem  (mis. C:\xampp\htdocs\tjsl), lalu menyalin kode dari si-tjsl-tahap1.
rem ==========================================================================
cd /d "%~dp0"
set "TUJUAN=%~dp0"
if "%TUJUAN:~-1%"=="\" set "TUJUAN=%TUJUAN:~0,-1%"
set "SUMBER=%TUJUAN%\si-tjsl-tahap1"
set "SEMENTARA=%TEMP%\tjsl-laravel-%RANDOM%"

set "PATH=C:\xampp\php;C:\xampp\mysql\bin;%PATH%"

where php >nul 2>nul
if errorlevel 1 (
  echo [GAGAL] PHP tidak ditemukan. Pastikan XAMPP terpasang di C:\xampp.
  goto selesai
)

php -r "exit(version_compare(PHP_VERSION, '8.2.0', '>=') ? 0 : 1);"
if errorlevel 1 (
  echo [GAGAL] Laravel 12 butuh PHP 8.2 atau lebih baru. Versi Anda:
  php -v
  goto selesai
)

where composer >nul 2>nul
if errorlevel 1 (
  echo [GAGAL] Composer tidak ditemukan. Pasang dari https://getcomposer.org/download/
  goto selesai
)

if not exist "%SUMBER%\config\tjsl.php" (
  echo [GAGAL] Folder si-tjsl-tahap1 tidak ditemukan di %TUJUAN%.
  goto selesai
)

if exist "%TUJUAN%\artisan" (
  echo [INFO] Laravel sudah terpasang di %TUJUAN%, langkah create-project dilewati.
) else (
  echo [1/6] Membuat proyek Laravel 12 ...
  call composer create-project "laravel/laravel:~12.0" "%SEMENTARA%" --no-interaction
  if errorlevel 1 goto gagal
  echo       Memindahkan berkas Laravel ke %TUJUAN% ...
  robocopy "%SEMENTARA%" "%TUJUAN%" /E /MOVE /NFL /NDL /NJH /NJS /NP >nul
  if errorlevel 8 goto gagal
)

cd /d "%TUJUAN%"

echo [2/6] Memasang paket spatie, livewire, dompdf, excel ...
call composer require "spatie/laravel-permission:~6.0" "livewire/livewire:~3.0" "barryvdh/laravel-dompdf:~3.0" "maatwebsite/excel:~3.1" --no-interaction
if errorlevel 1 (
  echo [PETUNJUK] Bila gagal karena ext-gd atau ext-zip, buka C:\xampp\php\php.ini,
  echo            hapus tanda ; di depan extension=gd dan extension=zip, lalu jalankan ulang.
  goto gagal
)

echo [3/6] Menerbitkan konfigurasi paket ...
if not exist "config\permission.php" (
  php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider" --no-interaction
)
if not exist "config\dompdf.php" (
  php artisan vendor:publish --provider="Barryvdh\DomPDF\ServiceProvider" --no-interaction
)
if not exist "config\excel.php" (
  php artisan vendor:publish --provider="Maatwebsite\Excel\ExcelServiceProvider" --tag=config --no-interaction
)

echo [4/6] Menyalin kode SI TJSL Tahap 1 ...
xcopy "%SUMBER%\*" "%TUJUAN%\" /E /Y /I /Q >nul
if errorlevel 1 goto gagal

echo [5/6] Mengatur .env untuk MySQL XAMPP ...
findstr /C:"SEED_PASSWORD" .env >nul 2>nul
if errorlevel 1 (
  powershell -NoProfile -Command "$e = Get-Content .env; $e = $e -replace '^DB_CONNECTION=sqlite','DB_CONNECTION=mysql' -replace '^# DB_HOST=','DB_HOST=' -replace '^# DB_PORT=','DB_PORT=' -replace '^# DB_DATABASE=laravel','DB_DATABASE=si_tjsl' -replace '^# DB_USERNAME=','DB_USERNAME=' -replace '^# DB_PASSWORD=','DB_PASSWORD=' -replace '^APP_NAME=Laravel','APP_NAME=\"SI TJSL\"' -replace '^APP_TIMEZONE=UTC','APP_TIMEZONE=Asia/Jakarta' -replace '^APP_LOCALE=en','APP_LOCALE=id'; $e += ''; if (-not ($e -match '^APP_TIMEZONE=')) { $e += 'APP_TIMEZONE=Asia/Jakarta' }; $e += 'SEED_PASSWORD=\"Ilustrasi#2026\"'; $e += 'TJSL_METODE_JASA=flat'; $e += 'TJSL_BASIS_PERSEN_JASA=tahunan'; $e += 'TJSL_POLLING_DETIK=20'; Set-Content .env $e"
)

php "%TUJUAN%\_atur_zona_waktu.php" "%TUJUAN%\config\app.php"

echo [6/6] Membuat database si_tjsl dan menjalankan migration + seeder ...
mysql -u root -e "CREATE DATABASE IF NOT EXISTS si_tjsl CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
if errorlevel 1 (
  echo [PETUNJUK] MySQL belum berjalan. Buka XAMPP Control Panel, klik Start pada MySQL,
  echo            lalu jalankan skrip ini lagi.
  goto selesai
)

php artisan migrate:fresh --seed --force
if errorlevel 1 goto gagal

echo.
echo [SELESAI] SI TJSL Tahap 1 terpasang di %TUJUAN%
echo Akun ilustrasi: ops01, akt01, manager01, admin01, PK5089, PK5108, PK5112
echo Kata sandi awal: Ilustrasi#2026
goto selesai

:gagal
echo.
echo [GAGAL] Langkah di atas gagal. Salin pesan error di atas dan kirimkan ke Claude.

:selesai
echo.
pause
endlocal
