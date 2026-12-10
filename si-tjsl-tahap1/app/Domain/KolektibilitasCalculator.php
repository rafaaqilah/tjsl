<?php

namespace App\Domain;

use App\Enums\StatusKolektibilitas;

/**
 * Menghitung posisi tunggakan dan status kolektibilitas satu kontrak per tanggal tertentu.
 *
 * Status ditentukan dari hari keterlambatan jadwal tertua yang belum lunas,
 * dengan batas dari config('tjsl.kolektibilitas') (ILUSTRASI, PRD Temuan 7).
 * Tindakan penagihan ditentukan dari jumlah jadwal tertunggak (fakta konteks:
 * < 3 bulan telepon, 3 s.d. 6 bulan surat peringatan, > 6 bulan kunjungan).
 */
final class KolektibilitasCalculator
{
    /**
     * @param  array<int, array{no:int, tanggal_jatuh_tempo:string, pokok:int, jasa:int, sisa_pokok:int, sisa_jasa:int}>  $jadwal  nominal dalam sen
     * @param  array{lancar_maks_hari:int, kurang_lancar_maks_hari:int, diragukan_maks_hari:int}  $batasKolek
     * @param  array{surat_mulai_bulan:int, kunjungan_lebih_dari_bulan:int}  $batasPenagihan
     * @return array{
     *     kewajiban:int, cicilan:int, tunggakan:int, tunggakan_pokok:int, tunggakan_jasa:int,
     *     jumlah_jadwal_tertunggak:int, telat_hari:int,
     *     saldo_pinjaman:int, saldo_jasa:int, jumlah_saldo:int,
     *     status:string, tindakan_penagihan:?string
     * }
     */
    public static function hitung(array $jadwal, string $perTanggal, array $batasKolek, array $batasPenagihan): array
    {
        $kewajiban = 0;
        $tunggakanPokok = 0;
        $tunggakanJasa = 0;
        $jumlahTertunggak = 0;
        $tempoTertua = null;
        $saldoPinjaman = 0;
        $saldoJasa = 0;

        usort($jadwal, fn (array $a, array $b) => $a['no'] <=> $b['no']);

        foreach ($jadwal as $j) {
            $saldoPinjaman += $j['sisa_pokok'];
            $saldoJasa += $j['sisa_jasa'];

            if ($j['tanggal_jatuh_tempo'] > $perTanggal) {
                continue;
            }

            $kewajiban += $j['pokok'] + $j['jasa'];

            if (($j['sisa_pokok'] + $j['sisa_jasa']) > 0) {
                $tunggakanPokok += $j['sisa_pokok'];
                $tunggakanJasa += $j['sisa_jasa'];
                $jumlahTertunggak++;
                $tempoTertua ??= $j['tanggal_jatuh_tempo'];
            }
        }

        $telatHari = 0;
        if ($tempoTertua !== null) {
            $telatHari = (int) floor((strtotime($perTanggal) - strtotime($tempoTertua)) / 86400);
        }

        $tunggakan = $tunggakanPokok + $tunggakanJasa;

        return [
            'kewajiban' => $kewajiban,
            'cicilan' => $kewajiban - $tunggakan,
            'tunggakan' => $tunggakan,
            'tunggakan_pokok' => $tunggakanPokok,
            'tunggakan_jasa' => $tunggakanJasa,
            'jumlah_jadwal_tertunggak' => $jumlahTertunggak,
            'telat_hari' => $telatHari,
            'saldo_pinjaman' => $saldoPinjaman,
            'saldo_jasa' => $saldoJasa,
            'jumlah_saldo' => $saldoPinjaman + $saldoJasa,
            'status' => self::status($telatHari, $batasKolek)->value,
            'tindakan_penagihan' => self::tindakanPenagihan($jumlahTertunggak, $batasPenagihan),
        ];
    }

    /**
     * @param  array{lancar_maks_hari:int, kurang_lancar_maks_hari:int, diragukan_maks_hari:int}  $batas
     */
    public static function status(int $telatHari, array $batas): StatusKolektibilitas
    {
        return match (true) {
            $telatHari <= $batas['lancar_maks_hari'] => StatusKolektibilitas::Lancar,
            $telatHari <= $batas['kurang_lancar_maks_hari'] => StatusKolektibilitas::KurangLancar,
            $telatHari <= $batas['diragukan_maks_hari'] => StatusKolektibilitas::Diragukan,
            default => StatusKolektibilitas::Macet,
        };
    }

    /**
     * @param  array{surat_mulai_bulan:int, kunjungan_lebih_dari_bulan:int}  $batas
     */
    public static function tindakanPenagihan(int $jumlahTertunggak, array $batas): ?string
    {
        return match (true) {
            $jumlahTertunggak === 0 => null,
            $jumlahTertunggak < $batas['surat_mulai_bulan'] => 'Telepon',
            $jumlahTertunggak <= $batas['kunjungan_lebih_dari_bulan'] => 'Surat Peringatan',
            default => 'Kunjungan',
        };
    }
}
