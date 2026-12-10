<?php

namespace App\Services;

use App\Domain\Uang;
use App\Exceptions\TransaksiDitolakException;
use App\Models\Kolektibilitas;
use App\Models\SuratTagih;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Surat tagih (surat peringatan) diterbitkan dari snapshot kolektibilitas bulanan.
 * Konteks: tunggakan 3–6 bulan ditagih dengan surat peringatan.
 * Nomor surat dimasukkan petugas (UR lama: "Masukan No Surat").
 */
class SuratTagihService
{
    public function terbitkan(Kolektibilitas $kolektibilitas, string $noSurat, string $tanggalSurat, ?User $pembuat = null): SuratTagih
    {
        $noSurat = trim($noSurat);
        if ($noSurat === '') {
            throw new TransaksiDitolakException('Nomor surat wajib diisi.');
        }

        if (Uang::keSen($kolektibilitas->tunggakan) <= 0) {
            throw new TransaksiDitolakException("Kontrak {$kolektibilitas->no_kontrak} tidak memiliki tunggakan pada periode ini.");
        }

        return DB::transaction(function () use ($kolektibilitas, $noSurat, $tanggalSurat, $pembuat) {
            if (SuratTagih::query()->whereKey($noSurat)->lockForUpdate()->exists()) {
                throw new TransaksiDitolakException("Nomor surat {$noSurat} sudah dipakai.");
            }

            return SuratTagih::create([
                'no_surat' => $noSurat,
                'no_kontrak' => $kolektibilitas->no_kontrak,
                'id_kolektibilitas' => $kolektibilitas->getKey(),
                'tanggal_surat' => $tanggalSurat,
                'kewajiban' => $kolektibilitas->kewajiban,
                'jumlah_cicilan' => $kolektibilitas->cicilan,
                'tunggakan' => $kolektibilitas->tunggakan,
                'tahun' => (int) Carbon::parse($tanggalSurat)->format('Y'),
                'dibuat_oleh' => $pembuat?->getKey(),
            ]);
        });
    }
}
