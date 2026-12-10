<?php

namespace App\Services;

use App\Enums\StatusVerifikasi;
use App\Enums\SumberAngsuran;
use App\Exceptions\TransaksiDitolakException;
use App\Models\Angsuran;
use App\Models\KonfirmasiPembayaran;
use App\Models\KontrakPinjaman;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Use case verifikasi konfirmasi pembayaran oleh Staf Operasional.
 * Penamaan use case menunggu keputusan (PRD aturan 5): "Memverifikasi Konfirmasi Pembayaran".
 *
 * Idempotensi:
 * - baris konfirmasi dikunci (lockForUpdate) dan statusnya diperiksa ulang di dalam transaksi;
 * - Terima kedua kali untuk konfirmasi yang sama mengembalikan angsuran yang sudah ada;
 * - nominal angsuran = nominal konfirmasi (tidak diketik ulang; PRD 4.2).
 */
class VerifikasiKonfirmasiService
{
    public function __construct(
        private readonly PencatatanAngsuranService $pencatatan,
        private readonly NotifikasiService $notifikasi,
    ) {
    }

    /**
     * @param  array{no_kontrak:string, referensi_mutasi:string, tanggal_mutasi:string}  $data
     */
    public function terima(int $idKonfirmasi, array $data, User $verifikator): Angsuran
    {
        return DB::transaction(function () use ($idKonfirmasi, $data, $verifikator) {
            $konfirmasi = KonfirmasiPembayaran::query()->lockForUpdate()->findOrFail($idKonfirmasi);

            if ($konfirmasi->status_verifikasi === StatusVerifikasi::Diterima) {
                $angsuran = $konfirmasi->angsuran()->first();
                if ($angsuran !== null) {
                    return $angsuran;
                }
            }

            if ($konfirmasi->status_verifikasi !== StatusVerifikasi::MenungguVerifikasi) {
                throw new TransaksiDitolakException('Konfirmasi ini sudah diverifikasi dengan status '.$konfirmasi->status_verifikasi->value.'.');
            }

            $kontrak = KontrakPinjaman::query()->find($data['no_kontrak']);
            if ($kontrak === null || $kontrak->id_mitra !== $konfirmasi->id_mitra) {
                throw new TransaksiDitolakException('Kontrak yang dipilih bukan milik mitra pengirim konfirmasi.');
            }

            if ($kontrak->status_kontrak !== 'Aktif') {
                throw new TransaksiDitolakException("Kontrak {$kontrak->no_kontrak} sudah lunas; pembayaran tidak dapat dialokasikan.");
            }

            $referensi = trim($data['referensi_mutasi']);
            $dipakai = KonfirmasiPembayaran::query()
                ->where('referensi_mutasi', $referensi)
                ->whereKeyNot($konfirmasi->getKey())
                ->exists();
            if ($dipakai) {
                throw new TransaksiDitolakException("Referensi mutasi {$referensi} sudah dipakai konfirmasi lain.");
            }

            $konfirmasi->forceFill([
                'status_verifikasi' => StatusVerifikasi::Diterima->value,
                'referensi_mutasi' => $referensi,
                'tanggal_mutasi' => $data['tanggal_mutasi'],
                'diverifikasi_oleh' => $verifikator->getKey(),
                'diverifikasi_pada' => now(),
                'alasan_penolakan' => null,
            ])->save();

            $angsuran = $this->pencatatan->catat(
                $kontrak,
                [
                    'nominal' => $konfirmasi->jumlah,
                    'tanggal' => $data['tanggal_mutasi'],
                    'referensi_mutasi' => $referensi,
                    'tanggal_mutasi' => $data['tanggal_mutasi'],
                    'pembayaran_bank' => $konfirmasi->pembayaran_bank,
                    'keterangan' => "Konfirmasi #{$konfirmasi->id_konfirmasi}",
                ],
                SumberAngsuran::Konfirmasi,
                $konfirmasi,
                $verifikator,
            );

            $this->notifikasi->tandaiReferensiDibaca(Notifikasi::TIPE_KONFIRMASI_BARU, (string) $konfirmasi->getKey());

            return $angsuran;
        });
    }

    public function tolak(int $idKonfirmasi, string $alasan, User $verifikator): KonfirmasiPembayaran
    {
        $alasan = trim($alasan);
        if ($alasan === '') {
            throw new TransaksiDitolakException('Alasan penolakan wajib diisi.');
        }

        return DB::transaction(function () use ($idKonfirmasi, $alasan, $verifikator) {
            $konfirmasi = KonfirmasiPembayaran::query()->lockForUpdate()->findOrFail($idKonfirmasi);

            if ($konfirmasi->status_verifikasi === StatusVerifikasi::Ditolak) {
                return $konfirmasi;
            }

            if ($konfirmasi->status_verifikasi !== StatusVerifikasi::MenungguVerifikasi) {
                throw new TransaksiDitolakException('Konfirmasi yang sudah Diterima tidak dapat ditolak.');
            }

            $konfirmasi->forceFill([
                'status_verifikasi' => StatusVerifikasi::Ditolak->value,
                'alasan_penolakan' => $alasan,
                'diverifikasi_oleh' => $verifikator->getKey(),
                'diverifikasi_pada' => now(),
            ])->save();

            $this->notifikasi->tandaiReferensiDibaca(Notifikasi::TIPE_KONFIRMASI_BARU, (string) $konfirmasi->getKey());

            return $konfirmasi;
        });
    }
}
