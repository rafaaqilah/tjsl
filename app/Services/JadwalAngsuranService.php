<?php

namespace App\Services;

use App\Domain\JadwalCalculator;
use App\Domain\Uang;
use App\Enums\StatusJadwal;
use App\Exceptions\TransaksiDitolakException;
use App\Models\JadwalPembayaran;
use App\Models\KontrakPinjaman;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Jadwal angsuran dibuat SISTEM dari data kontrak (konteks proyek; PRD Temuan 8).
 */
class JadwalAngsuranService
{
    /**
     * @return Collection<int, JadwalPembayaran>
     */
    public function buatUntukKontrak(KontrakPinjaman $kontrak): Collection
    {
        return DB::transaction(function () use ($kontrak) {
            $kontrak = KontrakPinjaman::query()->lockForUpdate()->findOrFail($kontrak->getKey());

            if ($kontrak->jadwal()->exists()) {
                throw new TransaksiDitolakException("Jadwal angsuran kontrak {$kontrak->no_kontrak} sudah ada.");
            }

            $baris = JadwalCalculator::hitung(
                $kontrak->pinjaman,
                $kontrak->persen_jasa,
                $kontrak->lama_angsuran,
                $kontrak->tanggal_mulai_cicil->toDateString(),
                (string) config('tjsl.jasa.basis_persen_jasa', 'tahunan'),
            );

            $hasil = collect();
            foreach ($baris as $b) {
                $hasil->push($kontrak->jadwal()->create([
                    'no' => $b['no'],
                    'tanggal_jatuh_tempo' => $b['tanggal_jatuh_tempo'],
                    'pokok' => $b['pokok'],
                    'jasa' => $b['jasa'],
                    'jumlah' => $b['jumlah'],
                    'pokok_terbayar' => '0.00',
                    'jasa_terbayar' => '0.00',
                    'status_jadwal' => StatusJadwal::BelumDibayar->value,
                ]));
            }

            return $hasil;
        });
    }

    /**
     * Nilai turunan kontrak dari kalkulator jadwal, dipakai form kontrak (Tahap 2)
     * dan seeder agar jasa_pinjaman, cicilan_per_bulan, dan tanggal_jatuh_tempo konsisten.
     *
     * @return array{jasa_pinjaman:string, cicilan_per_bulan:string, tanggal_jatuh_tempo:string}
     */
    public function hitungRingkasan(string $pinjaman, string $persenJasa, int $lama, string $tanggalMulaiCicil): array
    {
        $baris = JadwalCalculator::hitung(
            $pinjaman,
            $persenJasa,
            $lama,
            $tanggalMulaiCicil,
            (string) config('tjsl.jasa.basis_persen_jasa', 'tahunan'),
        );

        $totalJasa = array_sum(array_map(fn ($b) => Uang::keSen($b['jasa']), $baris));

        return [
            'jasa_pinjaman' => Uang::keDesimal($totalJasa),
            'cicilan_per_bulan' => $baris[0]['jumlah'],
            'tanggal_jatuh_tempo' => $baris[count($baris) - 1]['tanggal_jatuh_tempo'],
        ];
    }
}
