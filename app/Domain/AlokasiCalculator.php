<?php

namespace App\Domain;

use App\Enums\KategoriAlokasi;
use App\Enums\KomponenAlokasi;
use InvalidArgumentException;

/**
 * Alokasi satu pembayaran ke jadwal angsuran (PRD Temuan 4, aturan bisnis alokasi).
 *
 * Urutan WAJIB: jasa -> tunggakan pokok -> pokok berjalan; sisa = lebih bayar
 * untuk angsuran berikutnya.
 *
 * Definisi:
 * - Jadwal jatuh tempo  : jadwal belum lunas dengan tanggal jatuh tempo <= akhir bulan pembayaran.
 * - Jadwal berjalan     : jadwal jatuh tempo yang paling akhir; bila tidak ada, jadwal belum lunas terdekat.
 * - Jadwal tunggakan    : jadwal jatuh tempo selain jadwal berjalan.
 *
 * Langkah:
 * 1. Jasa seluruh jadwal tunggakan (tertua dulu), lalu jasa jadwal berjalan.
 *    [ISI: konfirmasi bahwa jasa tertunggak didahulukan dari jasa berjalan]
 * 2. Pokok jadwal tunggakan (tertua dulu).
 * 3. Pokok jadwal berjalan.
 * 4. Lebih bayar: jadwal berikutnya berurutan, masing-masing jasa lalu pokok (kategori dimuka).
 * 5. Sisa setelah seluruh jadwal lunas dicatat sebagai sisa lebih bayar (titipan).
 *
 * Kurang bayar tidak perlu dicatat terpisah: sisa jasa/pokok yang belum tertutup
 * tetap melekat pada jadwalnya dan otomatis terbaca sebagai tunggakan setelah jatuh tempo.
 * Bila kurang bayar tidak menutup jasa, yang tersisa adalah tunggakan JASA (PRD Temuan 4).
 */
final class AlokasiCalculator
{
    /**
     * @param  array<int, array{id:int, no:int, tanggal_jatuh_tempo:string, sisa_jasa:int, sisa_pokok:int}>  $jadwal  nominal dalam sen
     * @return array{
     *     alokasi: array<int, array{id_jadwal:int, no:int, komponen:string, kategori:string, nominal:int}>,
     *     total_jasa:int, total_pokok:int, sisa_lebih_bayar:int
     * }
     */
    public static function alokasikan(array $jadwal, int $nominalSen, string $tanggalBayar): array
    {
        if ($nominalSen <= 0) {
            throw new InvalidArgumentException('Nominal pembayaran harus lebih dari nol.');
        }

        $akhirBulan = date('Y-m-t', strtotime($tanggalBayar));

        usort($jadwal, fn (array $a, array $b) => $a['no'] <=> $b['no']);

        $belumLunas = array_values(array_filter(
            $jadwal,
            fn (array $j) => ($j['sisa_jasa'] + $j['sisa_pokok']) > 0,
        ));

        $jatuhTempo = array_values(array_filter(
            $belumLunas,
            fn (array $j) => $j['tanggal_jatuh_tempo'] <= $akhirBulan,
        ));

        if ($jatuhTempo !== []) {
            $berjalan = $jatuhTempo[count($jatuhTempo) - 1];
            $tunggakan = array_slice($jatuhTempo, 0, -1);
        } else {
            $berjalan = $belumLunas[0] ?? null;
            $tunggakan = [];
        }

        $berikutnya = $berjalan === null ? [] : array_values(array_filter(
            $belumLunas,
            fn (array $j) => $j['no'] > $berjalan['no'],
        ));

        $sisa = $nominalSen;
        $alokasi = [];

        $ambil = function (array $j, string $komponen, string $kategori) use (&$sisa, &$alokasi): void {
            if ($sisa <= 0) {
                return;
            }
            $kolom = $komponen === KomponenAlokasi::Jasa->value ? 'sisa_jasa' : 'sisa_pokok';
            $nominal = min($sisa, $j[$kolom]);
            if ($nominal <= 0) {
                return;
            }
            $alokasi[] = [
                'id_jadwal' => $j['id'],
                'no' => $j['no'],
                'komponen' => $komponen,
                'kategori' => $kategori,
                'nominal' => $nominal,
            ];
            $sisa -= $nominal;
        };

        foreach ($tunggakan as $j) {
            $ambil($j, KomponenAlokasi::Jasa->value, KategoriAlokasi::Tunggakan->value);
        }
        if ($berjalan !== null) {
            $ambil($berjalan, KomponenAlokasi::Jasa->value, KategoriAlokasi::Berjalan->value);
        }

        foreach ($tunggakan as $j) {
            $ambil($j, KomponenAlokasi::Pokok->value, KategoriAlokasi::Tunggakan->value);
        }

        if ($berjalan !== null) {
            $ambil($berjalan, KomponenAlokasi::Pokok->value, KategoriAlokasi::Berjalan->value);
        }

        foreach ($berikutnya as $j) {
            $ambil($j, KomponenAlokasi::Jasa->value, KategoriAlokasi::Dimuka->value);
            $ambil($j, KomponenAlokasi::Pokok->value, KategoriAlokasi::Dimuka->value);
        }

        $totalJasa = 0;
        $totalPokok = 0;
        foreach ($alokasi as $baris) {
            if ($baris['komponen'] === KomponenAlokasi::Jasa->value) {
                $totalJasa += $baris['nominal'];
            } else {
                $totalPokok += $baris['nominal'];
            }
        }

        return [
            'alokasi' => $alokasi,
            'total_jasa' => $totalJasa,
            'total_pokok' => $totalPokok,
            'sisa_lebih_bayar' => $sisa,
        ];
    }
}
