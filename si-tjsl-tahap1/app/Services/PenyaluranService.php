<?php

namespace App\Services;

use App\Domain\Uang;
use App\Exceptions\TransaksiDitolakException;
use App\Models\KontrakPinjaman;
use App\Models\Penyaluran;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Penyaluran dana oleh Staf Akuntansi (konteks proyek).
 * Dalam satu transaksi: simpan penyaluran -> jurnal penyaluran otomatis -> jadwal angsuran
 * (bila belum ada).
 */
class PenyaluranService
{
    public function __construct(
        private readonly JurnalService $jurnal,
        private readonly JadwalAngsuranService $jadwal,
    ) {
    }

    /**
     * @param  array{tanggal_transfer:string, jumlah:string, bank_tujuan:string, no_rekening:string, atas_nama:string, no_bg?:?string}  $data
     */
    public function salurkan(KontrakPinjaman $kontrak, array $data, ?User $pencatat = null): Penyaluran
    {
        return DB::transaction(function () use ($kontrak, $data, $pencatat) {
            $kontrak = KontrakPinjaman::query()->lockForUpdate()->findOrFail($kontrak->getKey());

            if ($kontrak->status_kontrak !== 'Aktif') {
                throw new TransaksiDitolakException("Kontrak {$kontrak->no_kontrak} tidak aktif.");
            }

            if ($kontrak->no_virtual_account === null) {
                throw new TransaksiDitolakException("Nomor VA kontrak {$kontrak->no_kontrak} belum diisi.");
            }

            if (! $kontrak->jaminan()->exists()) {
                throw new TransaksiDitolakException("Jaminan kontrak {$kontrak->no_kontrak} belum dicatat.");
            }

            $sudahDisalurkan = Uang::dariAgregat($kontrak->penyaluran()->sum('jumlah'));
            $jumlah = Uang::keSen($data['jumlah']);

            if ($jumlah <= 0) {
                throw new TransaksiDitolakException('Jumlah penyaluran harus lebih dari nol.');
            }

            if ($sudahDisalurkan + $jumlah > Uang::keSen($kontrak->pinjaman)) {
                throw new TransaksiDitolakException('Total penyaluran melebihi nilai pinjaman kontrak.');
            }

            $penyaluran = $kontrak->penyaluran()->create([
                'tanggal_transfer' => $data['tanggal_transfer'],
                'jumlah' => Uang::keDesimal($jumlah),
                'bank_tujuan' => $data['bank_tujuan'],
                'no_rekening' => $data['no_rekening'],
                'atas_nama' => $data['atas_nama'],
                'no_bg' => $data['no_bg'] ?? null,
                'dicatat_oleh' => $pencatat?->getKey(),
            ]);

            $jurnal = $this->jurnal->jurnalPenyaluran($penyaluran, $pencatat);
            $penyaluran->update(['no_bukti' => $jurnal->no_bukti]);

            if (! $kontrak->jadwal()->exists()) {
                $this->jadwal->buatUntukKontrak($kontrak);
            }

            return $penyaluran->refresh();
        });
    }
}
