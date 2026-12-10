<?php

namespace App\Domain;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Membentuk jadwal angsuran dari data kontrak.
 *
 * Metode jasa: flat (PRD Temuan 12, asumsi [Menebak] yang dapat dikonfigurasi).
 *   total jasa = pinjaman x persen_jasa / 100 x faktor waktu
 *   faktor waktu = lama/12 untuk basis tahunan, lama untuk basis bulanan.
 * Pembulatan: pokok dan jasa per bulan dibulatkan ke bawah ke rupiah penuh;
 * selisih pembulatan diserap angsuran terakhir. [ISI: aturan resmi]
 *
 * Tanggal jatuh tempo ke-n = tanggal mulai cicil + (n-1) bulan. Bila tanggal
 * tidak ada di bulan tersebut (mis. 31), dipakai hari terakhir bulan itu.
 */
final class JadwalCalculator
{
    /**
     * @return array<int, array{no:int, tanggal_jatuh_tempo:string, pokok:string, jasa:string, jumlah:string}>
     */
    public static function hitung(
        string $pinjaman,
        string $persenJasa,
        int $lamaBulan,
        string $tanggalMulaiCicil,
        string $basisPersen = 'tahunan',
    ): array {
        if ($lamaBulan < 1) {
            throw new InvalidArgumentException('Lama angsuran minimal 1 bulan.');
        }

        $pinjamanSen = Uang::keSen($pinjaman);
        if ($pinjamanSen <= 0) {
            throw new InvalidArgumentException('Nilai pinjaman harus lebih dari nol.');
        }

        $totalJasaSen = self::totalJasaSen($pinjamanSen, $persenJasa, $lamaBulan, $basisPersen);

        $pokokPerBulan = intdiv(intdiv($pinjamanSen, $lamaBulan), 100) * 100;
        $jasaPerBulan = intdiv(intdiv($totalJasaSen, $lamaBulan), 100) * 100;

        $mulai = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggalMulaiCicil);
        if ($mulai === false) {
            throw new InvalidArgumentException("Tanggal mulai cicil tidak valid: {$tanggalMulaiCicil}");
        }

        $jadwal = [];
        $sisaPokok = $pinjamanSen;
        $sisaJasa = $totalJasaSen;

        for ($no = 1; $no <= $lamaBulan; $no++) {
            $terakhir = $no === $lamaBulan;
            $pokok = $terakhir ? $sisaPokok : $pokokPerBulan;
            $jasa = $terakhir ? $sisaJasa : $jasaPerBulan;
            $sisaPokok -= $pokok;
            $sisaJasa -= $jasa;

            $jadwal[] = [
                'no' => $no,
                'tanggal_jatuh_tempo' => self::tambahBulan($mulai, $no - 1)->format('Y-m-d'),
                'pokok' => Uang::keDesimal($pokok),
                'jasa' => Uang::keDesimal($jasa),
                'jumlah' => Uang::keDesimal($pokok + $jasa),
            ];
        }

        return $jadwal;
    }

    public static function totalJasaSen(int $pinjamanSen, string $persenJasa, int $lamaBulan, string $basisPersen = 'tahunan'): int
    {
        $persenBasisPoin = Uang::keSen($persenJasa);
        if ($persenBasisPoin < 0) {
            throw new InvalidArgumentException('Persen jasa tidak boleh negatif.');
        }

        $pembilang = $pinjamanSen * $persenBasisPoin * $lamaBulan;
        $penyebut = $basisPersen === 'bulanan' ? 10000 : 10000 * 12;

        return intdiv($pembilang * 2 + $penyebut, $penyebut * 2);
    }

    public static function tambahBulan(DateTimeImmutable $tanggal, int $bulan): DateTimeImmutable
    {
        $tahun = (int) $tanggal->format('Y');
        $bulanAwal = (int) $tanggal->format('n');
        $hari = (int) $tanggal->format('j');

        $indeks = ($bulanAwal - 1) + $bulan;
        $tahunBaru = $tahun + intdiv($indeks, 12);
        $bulanBaru = ($indeks % 12) + 1;

        $hariTerakhir = (int) (new DateTimeImmutable(sprintf('%04d-%02d-01', $tahunBaru, $bulanBaru)))->format('t');

        return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $tahunBaru, $bulanBaru, min($hari, $hariTerakhir)));
    }
}
