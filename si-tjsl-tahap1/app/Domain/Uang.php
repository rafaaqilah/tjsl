<?php

namespace App\Domain;

use InvalidArgumentException;

/**
 * Konversi nominal uang antara string desimal (format kolom DECIMAL(18,2))
 * dan bilangan bulat sen. Seluruh perhitungan domain memakai sen (int)
 * agar tidak ada galat pembulatan float.
 */
final class Uang
{
    public static function keSen(string|int|float|null $nilai): int
    {
        if ($nilai === null || $nilai === '') {
            return 0;
        }

        if (is_int($nilai)) {
            return $nilai * 100;
        }

        if (is_float($nilai)) {
            return (int) round($nilai * 100);
        }

        $teks = trim($nilai);

        if (! preg_match('/^(-)?(\d+)(?:\.(\d{1,2}))?$/', $teks, $cocok)) {
            throw new InvalidArgumentException("Nominal tidak valid: {$nilai}");
        }

        $negatif = ($cocok[1] ?? '') === '-';
        $rupiah = (int) $cocok[2];
        $sen = isset($cocok[3]) ? (int) str_pad($cocok[3], 2, '0') : 0;
        $hasil = $rupiah * 100 + $sen;

        return $negatif ? -$hasil : $hasil;
    }

    /**
     * Mengubah hasil agregat database (SUM/AVG) menjadi sen.
     * PDO MySQL mengembalikan DECIMAL sebagai string; agregat tanpa baris bernilai NULL/0.
     * Digit desimal ketiga dan seterusnya dibulatkan setengah ke atas.
     */
    public static function dariAgregat(mixed $nilai): int
    {
        if ($nilai === null || $nilai === '') {
            return 0;
        }

        if (is_int($nilai) || is_float($nilai)) {
            return self::keSen($nilai);
        }

        $teks = trim((string) $nilai);

        if (! preg_match('/^(-)?(\d+)(?:\.(\d+))?$/', $teks, $cocok)) {
            throw new InvalidArgumentException("Nilai agregat tidak valid: {$teks}");
        }

        $desimal = str_pad($cocok[3] ?? '', 3, '0');
        $sen = ((int) $cocok[2]) * 100 + (int) substr($desimal, 0, 2);
        if ((int) $desimal[2] >= 5) {
            $sen++;
        }

        return ($cocok[1] ?? '') === '-' ? -$sen : $sen;
    }

    public static function keDesimal(int $sen): string
    {
        $negatif = $sen < 0;
        $mutlak = abs($sen);
        $teks = intdiv($mutlak, 100).'.'.str_pad((string) ($mutlak % 100), 2, '0', STR_PAD_LEFT);

        return $negatif ? '-'.$teks : $teks;
    }

    public static function format(string|int|float|null $nilai): string
    {
        $sen = self::keSen($nilai);
        $negatif = $sen < 0;
        $mutlak = abs($sen);
        $teks = 'Rp'.number_format(intdiv($mutlak, 100), 0, ',', '.');

        if ($mutlak % 100 !== 0) {
            $teks .= ','.str_pad((string) ($mutlak % 100), 2, '0', STR_PAD_LEFT);
        }

        return $negatif ? '-'.$teks : $teks;
    }
}
