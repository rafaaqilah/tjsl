<?php

namespace App\Services;

use App\Domain\Uang;
use App\Enums\Peran;
use App\Models\KonfirmasiPembayaran;
use App\Models\KritikSaran;
use App\Models\Notifikasi;
use App\Models\User;

/**
 * Notifikasi untuk Portal Unit TJSL (badge + pop-up via polling; tanpa WebSocket).
 * Penerima konfirmasi baru: seluruh Staf Operasional aktif (PRD 3.2, [Kemungkinan Besar]).
 */
class NotifikasiService
{
    public function konfirmasiBaru(KonfirmasiPembayaran $konfirmasi): void
    {
        $konfirmasi->loadMissing('mitra');

        $this->kirimKePeran(
            Peran::StafOperasional,
            Notifikasi::TIPE_KONFIRMASI_BARU,
            'Konfirmasi pembayaran baru',
            sprintf(
                '%s mengonfirmasi transfer %s tanggal %s.',
                $konfirmasi->mitra->nama_pemilik,
                Uang::format($konfirmasi->jumlah),
                $konfirmasi->tanggal->format('d-m-Y'),
            ),
            (string) $konfirmasi->getKey(),
            '/tjsl/verifikasi/'.$konfirmasi->getKey(),
        );
    }

    public function kritikSaranBaru(KritikSaran $kritikSaran): void
    {
        $kritikSaran->loadMissing('mitra');

        $this->kirimKePeran(
            Peran::StafOperasional,
            Notifikasi::TIPE_KRITIK_SARAN_BARU,
            $kritikSaran->jenis.' baru dari mitra',
            $kritikSaran->mitra->nama_pemilik.': '.$kritikSaran->judul,
            (string) $kritikSaran->getKey(),
            '/tjsl/kritik-saran/'.$kritikSaran->getKey(),
        );
    }

    /**
     * Setelah konfirmasi diverifikasi (oleh siapa pun), notifikasinya dianggap selesai
     * untuk semua penerima agar badge tidak menghitung pekerjaan yang sudah tuntas.
     */
    public function tandaiReferensiDibaca(string $tipe, string $referensiId): int
    {
        return Notifikasi::query()
            ->where('tipe', $tipe)
            ->where('referensi_id', $referensiId)
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);
    }

    public function jumlahBelumDibaca(User $user): int
    {
        return Notifikasi::query()->untuk($user->getKey())->belumDibaca()->count();
    }

    private function kirimKePeran(Peran $peran, string $tipe, string $judul, string $pesan, string $referensiId, string $url): void
    {
        $penerima = User::query()->aktif()->role($peran->value)->pluck('id_user');

        foreach ($penerima as $idUser) {
            Notifikasi::firstOrCreate(
                ['id_user' => $idUser, 'tipe' => $tipe, 'referensi_id' => $referensiId],
                ['judul' => $judul, 'pesan' => $pesan, 'url' => $url],
            );
        }
    }
}
