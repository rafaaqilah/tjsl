<?php

namespace App\Services;

use App\Domain\KolektibilitasCalculator;
use App\Domain\Uang;
use App\Enums\StatusKolektibilitas;
use App\Exceptions\TransaksiDitolakException;
use App\Models\AlokasiAngsuran;
use App\Models\JadwalPembayaran;
use App\Models\Kolektibilitas;
use App\Models\KontrakPinjaman;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Snapshot kolektibilitas akhir bulan (PRD 4.3, Temuan 7).
 * Posisi dihitung PER TANGGAL akhir bulan dari alokasi angsuran yang tanggalnya
 * <= akhir bulan, sehingga hasil periode lalu tidak berubah oleh pembayaran sesudahnya.
 * Sistem menghitung status_sistem; Staf Akuntansi dapat menetapkan status_kolek berbeda
 * dengan alasan, dan penetapan itu tidak ditimpa saat hitung ulang.
 */
class KolektibilitasService
{
    /**
     * @return Collection<int, Kolektibilitas>
     */
    public function hitungPeriode(int $tahun, int $bulan): Collection
    {
        $perTanggal = Carbon::create($tahun, $bulan, 1)->endOfMonth()->toDateString();

        $kontrakList = KontrakPinjaman::query()
            ->whereDate('tanggal_realisasi', '<=', $perTanggal)
            ->whereHas('jadwal')
            ->orderBy('no_kontrak')
            ->get();

        return DB::transaction(function () use ($kontrakList, $tahun, $bulan, $perTanggal) {
            $hasil = collect();

            foreach ($kontrakList as $kontrak) {
                $posisi = $this->posisiKontrak($kontrak, $perTanggal);

                $ada = Kolektibilitas::query()
                    ->where('no_kontrak', $kontrak->no_kontrak)
                    ->where('tahun', $tahun)
                    ->where('bulan', $bulan)
                    ->lockForUpdate()
                    ->first();

                $nilai = [
                    'kewajiban' => Uang::keDesimal($posisi['kewajiban']),
                    'cicilan' => Uang::keDesimal($posisi['cicilan']),
                    'tunggakan' => Uang::keDesimal($posisi['tunggakan']),
                    'jumlah_jadwal_tertunggak' => $posisi['jumlah_jadwal_tertunggak'],
                    'telat' => $posisi['telat_hari'],
                    'saldo_pinjaman' => Uang::keDesimal($posisi['saldo_pinjaman']),
                    'saldo_jasa' => Uang::keDesimal($posisi['saldo_jasa']),
                    'jumlah_saldo' => Uang::keDesimal($posisi['jumlah_saldo']),
                    'status_sistem' => $posisi['status'],
                    'tindakan_penagihan' => $posisi['tindakan_penagihan'],
                ];

                if ($ada === null) {
                    $hasil->push(Kolektibilitas::create($nilai + [
                        'no_kontrak' => $kontrak->no_kontrak,
                        'tahun' => $tahun,
                        'bulan' => $bulan,
                        'status_kolek' => $posisi['status'],
                    ]));

                    continue;
                }

                if (! $ada->ditetapkanManual()) {
                    $nilai['status_kolek'] = $posisi['status'];
                }

                $ada->update($nilai);
                $hasil->push($ada->refresh());
            }

            return $hasil;
        });
    }

    public function tetapkan(Kolektibilitas $kolektibilitas, StatusKolektibilitas $status, string $alasan, User $penetap): Kolektibilitas
    {
        $alasan = trim($alasan);

        if ($status !== $kolektibilitas->status_sistem && $alasan === '') {
            throw new TransaksiDitolakException('Alasan wajib diisi bila status berbeda dari hasil hitung sistem.');
        }

        $kolektibilitas->update([
            'status_kolek' => $status->value,
            'alasan_penetapan' => $alasan === '' ? null : $alasan,
            'ditetapkan_oleh' => $penetap->getKey(),
        ]);

        return $kolektibilitas->refresh();
    }

    /**
     * @return array<string, int|string|null>
     */
    public function posisiKontrak(KontrakPinjaman $kontrak, string $perTanggal): array
    {
        $jadwal = JadwalPembayaran::query()
            ->where('no_kontrak', $kontrak->no_kontrak)
            ->orderBy('no')
            ->get();

        $terbayar = AlokasiAngsuran::query()
            ->join('angsuran', 'angsuran.id_angsuran', '=', 'alokasi_angsuran.id_angsuran')
            ->where('angsuran.no_kontrak', $kontrak->no_kontrak)
            ->whereDate('angsuran.tanggal', '<=', $perTanggal)
            ->groupBy('alokasi_angsuran.id_jadwal', 'alokasi_angsuran.komponen')
            ->select('alokasi_angsuran.id_jadwal', 'alokasi_angsuran.komponen', DB::raw('SUM(alokasi_angsuran.nominal) AS total'))
            ->get()
            ->groupBy('id_jadwal');

        $baris = $jadwal->map(function (JadwalPembayaran $j) use ($terbayar) {
            $alokasi = $terbayar->get($j->id_jadwal, collect());
            $jasaBayar = 0;
            $pokokBayar = 0;
            foreach ($alokasi as $a) {
                $komponen = $a->komponen instanceof \BackedEnum ? $a->komponen->value : $a->komponen;
                $nominal = Uang::dariAgregat($a->total);
                if ($komponen === 'jasa') {
                    $jasaBayar += $nominal;
                } else {
                    $pokokBayar += $nominal;
                }
            }

            return [
                'no' => $j->no,
                'tanggal_jatuh_tempo' => $j->tanggal_jatuh_tempo->toDateString(),
                'pokok' => Uang::keSen($j->pokok),
                'jasa' => Uang::keSen($j->jasa),
                'sisa_pokok' => Uang::keSen($j->pokok) - $pokokBayar,
                'sisa_jasa' => Uang::keSen($j->jasa) - $jasaBayar,
            ];
        })->all();

        return KolektibilitasCalculator::hitung(
            $baris,
            $perTanggal,
            [
                'lancar_maks_hari' => (int) config('tjsl.kolektibilitas.lancar_maks_hari'),
                'kurang_lancar_maks_hari' => (int) config('tjsl.kolektibilitas.kurang_lancar_maks_hari'),
                'diragukan_maks_hari' => (int) config('tjsl.kolektibilitas.diragukan_maks_hari'),
            ],
            [
                'surat_mulai_bulan' => (int) config('tjsl.penagihan.surat_mulai_bulan'),
                'kunjungan_lebih_dari_bulan' => (int) config('tjsl.penagihan.kunjungan_lebih_dari_bulan'),
            ],
        );
    }
}
