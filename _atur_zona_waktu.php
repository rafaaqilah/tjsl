<?php

// Dipanggil oleh pasang-si-tjsl.bat: membuat config/app.php membaca APP_TIMEZONE dari .env
// (default Asia/Jakarta). Aman dijalankan berulang kali.

$berkas = $argv[1] ?? '';
if ($berkas === '' || ! is_file($berkas)) {
    fwrite(STDERR, "config/app.php tidak ditemukan: {$berkas}\n");
    exit(1);
}

$isi = file_get_contents($berkas);
if (str_contains($isi, "env('APP_TIMEZONE'")) {
    echo "Zona waktu sudah diatur.\n";
    exit(0);
}

$baru = preg_replace("/'timezone'\\s*=>\\s*'UTC'/", "'timezone' => env('APP_TIMEZONE', 'Asia/Jakarta')", $isi, 1, $jumlah);
if ($jumlah !== 1) {
    echo "Baris timezone tidak ditemukan; config/app.php dibiarkan.\n";
    exit(0);
}

file_put_contents($berkas, $baru);
echo "Zona waktu diatur ke APP_TIMEZONE (Asia/Jakarta).\n";
