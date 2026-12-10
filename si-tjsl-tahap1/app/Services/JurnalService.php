<?php

namespace App\Services;

use App\Domain\Uang;
use App\Enums\SumberJurnal;
use App\Exceptions\TransaksiDitolakException;
use App\Models\Angsuran;
use App\Models\Coa;
use App\Models\JurnalUmum;
use App\Models\Penyaluran;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Pencatatan jurnal umum (manual dan otomatis) dengan aturan:
 * - total debet = total kredit, dan lebih dari nol;
 * - setiap baris hanya berisi debet ATAU kredit;
 * - akun harus ada di COA dan aktif;
 * - jurnal otomatis unik per sumber (sumber_tipe + sumber_id), sehingga
 *   penyaluran/angsuran yang sama tidak bisa terjurnal dua kali (PRD Temuan 5).
 *
 * Akun jurnal otomatis diambil dari config('tjsl.coa') (ILUSTRASI, [ISI: COA resmi]).
 */
class JurnalService
{
    public function __construct(private readonly NomorBuktiService $nomorBukti)
    {
    }

    /**
     * @param  array{tanggal:string, uraian:string, grup?:?string, sumber_tipe?:SumberJurnal, sumber_id?:?string, jenis_nomor?:string}  $kepala
     * @param  array<int, array{kode_rekening:string, debet?:string, kredit?:string, deskripsi?:?string}>  $baris
     */
    public function catat(array $kepala, array $baris, ?User $pembuat = null): JurnalUmum
    {
        return DB::transaction(function () use ($kepala, $baris, $pembuat) {
            $sumberTipe = $kepala['sumber_tipe'] ?? SumberJurnal::Manual;
            $sumberId = $kepala['sumber_id'] ?? null;

            if ($sumberTipe->otomatis() && $sumberId !== null) {
                $ada = JurnalUmum::query()
                    ->where('sumber_tipe', $sumberTipe->value)
                    ->where('sumber_id', $sumberId)
                    ->lockForUpdate()
                    ->first();

                if ($ada !== null) {
                    return $ada;
                }
            }

            [$barisBersih, $totalSen] = $this->validasiBaris($baris);

            $noBukti = $this->nomorBukti->berikutnya($kepala['jenis_nomor'] ?? 'manual', $kepala['tanggal']);

            $jurnal = JurnalUmum::create([
                'no_bukti' => $noBukti,
                'tanggal' => $kepala['tanggal'],
                'nilai' => Uang::keDesimal($totalSen),
                'grup' => $kepala['grup'] ?? null,
                'uraian' => $kepala['uraian'],
                'sumber_tipe' => $sumberTipe->value,
                'sumber_id' => $sumberId,
                'dibuat_oleh' => $pembuat?->getKey(),
            ]);

            $jurnal->detail()->createMany($barisBersih);

            return $jurnal->load('detail');
        });
    }

    /**
     * Penyaluran: Dr Piutang Mitra Binaan / Cr Bank Penyaluran.
     */
    public function jurnalPenyaluran(Penyaluran $penyaluran, ?User $pembuat = null): JurnalUmum
    {
        $penyaluran->loadMissing('kontrak.mitra');
        $kontrak = $penyaluran->kontrak;

        return $this->catat([
            'tanggal' => $penyaluran->tanggal_transfer->toDateString(),
            'uraian' => "Penyaluran pinjaman {$kontrak->no_kontrak} a.n. {$kontrak->mitra->nama_pemilik}",
            'grup' => 'Penyaluran',
            'sumber_tipe' => SumberJurnal::Penyaluran,
            'sumber_id' => (string) $penyaluran->getKey(),
            'jenis_nomor' => 'penyaluran',
        ], [
            [
                'kode_rekening' => config('tjsl.coa.piutang_mitra_binaan'),
                'debet' => $penyaluran->jumlah,
                'deskripsi' => "Piutang {$kontrak->no_kontrak}",
            ],
            [
                'kode_rekening' => config('tjsl.coa.bank_penyaluran'),
                'kredit' => $penyaluran->jumlah,
                'deskripsi' => "Transfer ke {$penyaluran->bank_tujuan} {$penyaluran->no_rekening}",
            ],
        ], $pembuat);
    }

    /**
     * Penerimaan angsuran:
     *   Dr Bank Virtual Account          = jumlah diterima
     *   Cr Piutang Mitra Binaan          = pokok teralokasi (termasuk pokok dimuka)
     *   Cr Pendapatan Jasa               = jasa teralokasi
     *   Cr Titipan Lebih Bayar Mitra     = sisa setelah seluruh jadwal lunas
     *
     * Catatan: jasa diakui saat diterima. Penyesuaian akrual/tangguhan jasa
     * (UR lama: Jurnal Penyesuaian Piutang Bunga) di luar cakupan PRD.
     */
    public function jurnalAngsuran(Angsuran $angsuran, ?User $pembuat = null): JurnalUmum
    {
        $angsuran->loadMissing('kontrak.mitra');
        $kontrak = $angsuran->kontrak;

        $baris = [
            [
                'kode_rekening' => config('tjsl.coa.bank_virtual_account'),
                'debet' => $angsuran->jumlah,
                'deskripsi' => "Mutasi VA {$angsuran->referensi_mutasi}",
            ],
        ];

        if (Uang::keSen($angsuran->pokok) > 0) {
            $baris[] = [
                'kode_rekening' => config('tjsl.coa.piutang_mitra_binaan'),
                'kredit' => $angsuran->pokok,
                'deskripsi' => "Angsuran pokok {$kontrak->no_kontrak}",
            ];
        }

        if (Uang::keSen($angsuran->jasa) > 0) {
            $baris[] = [
                'kode_rekening' => config('tjsl.coa.pendapatan_jasa'),
                'kredit' => $angsuran->jasa,
                'deskripsi' => "Jasa pinjaman {$kontrak->no_kontrak}",
            ];
        }

        if (Uang::keSen($angsuran->lebih_bayar) > 0) {
            $baris[] = [
                'kode_rekening' => config('tjsl.coa.titipan_lebih_bayar'),
                'kredit' => $angsuran->lebih_bayar,
                'deskripsi' => "Lebih bayar {$kontrak->no_kontrak}",
            ];
        }

        return $this->catat([
            'tanggal' => $angsuran->tanggal->toDateString(),
            'uraian' => "Penerimaan angsuran {$kontrak->no_kontrak} a.n. {$kontrak->mitra->nama_pemilik}",
            'grup' => 'Angsuran',
            'sumber_tipe' => SumberJurnal::Angsuran,
            'sumber_id' => (string) $angsuran->getKey(),
            'jenis_nomor' => 'angsuran',
        ], $baris, $pembuat);
    }

    /**
     * @param  array<int, array{kode_rekening:string, debet?:string, kredit?:string, deskripsi?:?string}>  $baris
     * @return array{0: array<int, array{kode_rekening:string, debet:string, kredit:string, deskripsi:?string}>, 1:int}
     */
    private function validasiBaris(array $baris): array
    {
        if (count($baris) < 2) {
            throw new TransaksiDitolakException('Jurnal minimal terdiri dari dua baris.');
        }

        $kodeAktif = Coa::query()
            ->aktif()
            ->whereIn('kode_rekening', array_column($baris, 'kode_rekening'))
            ->pluck('kode_rekening')
            ->all();

        $totalDebet = 0;
        $totalKredit = 0;
        $bersih = [];

        foreach ($baris as $i => $b) {
            $nomor = $i + 1;
            $kode = $b['kode_rekening'] ?? null;

            if (! in_array($kode, $kodeAktif, true)) {
                throw new TransaksiDitolakException("Baris {$nomor}: kode rekening {$kode} tidak ada atau tidak aktif di COA.");
            }

            $debet = Uang::keSen($b['debet'] ?? '0');
            $kredit = Uang::keSen($b['kredit'] ?? '0');

            if ($debet < 0 || $kredit < 0) {
                throw new TransaksiDitolakException("Baris {$nomor}: nominal tidak boleh negatif.");
            }

            if (($debet > 0) === ($kredit > 0)) {
                throw new TransaksiDitolakException("Baris {$nomor}: isi debet ATAU kredit, tidak keduanya dan tidak kosong.");
            }

            $totalDebet += $debet;
            $totalKredit += $kredit;

            $bersih[] = [
                'kode_rekening' => $kode,
                'debet' => Uang::keDesimal($debet),
                'kredit' => Uang::keDesimal($kredit),
                'deskripsi' => $b['deskripsi'] ?? null,
            ];
        }

        if ($totalDebet !== $totalKredit) {
            throw new TransaksiDitolakException(sprintf(
                'Jurnal tidak seimbang: debet %s, kredit %s.',
                Uang::format(Uang::keDesimal($totalDebet)),
                Uang::format(Uang::keDesimal($totalKredit)),
            ));
        }

        return [$bersih, $totalDebet];
    }
}
