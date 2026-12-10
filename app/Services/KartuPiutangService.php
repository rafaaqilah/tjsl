<?php

namespace App\Services;

use App\Domain\Uang;
use App\Enums\KomponenAlokasi;
use App\Enums\StatusJadwal;
use App\Models\Angsuran;
use App\Models\JadwalPembayaran;
use App\Models\KontrakPinjaman;
use App\Models\MitraBinaan;

/**
 * Menyusun kartu piutang satu kontrak (dipakai Portal Mitra, Portal TJSL, dan cetak PDF Tahap 4).
 * Seluruh nominal dikembalikan sebagai string desimal 2 angka (format kolom DECIMAL(18,2)).
 */
class KartuPiutangService
{
    public function __construct(private readonly KolektibilitasService $kolektibilitas)
    {
    }

    /**
     * Kontrak yang ditampilkan untuk mitra: kontrak aktif terbaru, atau kontrak terakhir bila semua lunas.
     */
    public function kontrakUtama(MitraBinaan $mitra): ?KontrakPinjaman
    {
        return $mitra->kontrak()
            ->orderByRaw("CASE WHEN status_kontrak = 'Aktif' THEN 0 ELSE 1 END")
            ->orderByDesc('tanggal_realisasi')
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function kartu(KontrakPinjaman $kontrak, ?string $perTanggal = null): array
    {
        $perTanggal ??= now()->toDateString();
        $kontrak->loadMissing(['mitra', 'jaminan']);

        $jadwal = JadwalPembayaran::query()
            ->where('no_kontrak', $kontrak->no_kontrak)
            ->orderBy('no')
            ->get();

        $angsuran = Angsuran::query()
            ->with('alokasi')
            ->where('no_kontrak', $kontrak->no_kontrak)
            ->orderBy('tanggal')
            ->orderBy('id_angsuran')
            ->get();

        $totalPokok = Uang::keSen($kontrak->pinjaman);
        $totalJasa = 0;
        foreach ($jadwal as $j) {
            $totalJasa += Uang::keSen($j->jasa);
        }

        $barisJadwal = $jadwal->map(fn (JadwalPembayaran $j) => [
            'id_jadwal' => $j->id_jadwal,
            'no' => $j->no,
            'tanggal_jatuh_tempo' => $j->tanggal_jatuh_tempo->toDateString(),
            'pokok' => $j->pokok,
            'jasa' => $j->jasa,
            'jumlah' => $j->jumlah,
            'pokok_terbayar' => $j->pokok_terbayar,
            'jasa_terbayar' => $j->jasa_terbayar,
            'sisa' => $j->sisa(),
            'status' => $j->status_jadwal->value,
            'lewat_jatuh_tempo' => $j->status_jadwal !== StatusJadwal::Lunas
                && $j->tanggal_jatuh_tempo->toDateString() < $perTanggal,
        ])->all();

        $pokokKumulatif = 0;
        $jasaKumulatif = 0;
        $titipan = 0;
        $barisAngsuran = [];
        foreach ($angsuran as $a) {
            $pokok = 0;
            $jasa = 0;
            foreach ($a->alokasi as $al) {
                if ($al->komponen === KomponenAlokasi::Jasa) {
                    $jasa += Uang::keSen($al->nominal);
                } else {
                    $pokok += Uang::keSen($al->nominal);
                }
            }
            $pokokKumulatif += $pokok;
            $jasaKumulatif += $jasa;
            $titipan += Uang::keSen($a->lebih_bayar);

            $barisAngsuran[] = [
                'id_angsuran' => $a->id_angsuran,
                'tanggal' => $a->tanggal->toDateString(),
                'no_bukti' => $a->no_bukti,
                'sumber' => $a->sumber->value,
                'pokok' => Uang::keDesimal($pokok),
                'jasa' => Uang::keDesimal($jasa),
                'lebih_bayar' => $a->lebih_bayar,
                'jumlah' => $a->jumlah,
                'saldo_pokok' => Uang::keDesimal($totalPokok - $pokokKumulatif),
                'saldo_jasa' => Uang::keDesimal($totalJasa - $jasaKumulatif),
            ];
        }

        $posisi = $this->kolektibilitas->posisiKontrak($kontrak, $perTanggal);

        $berikutnya = $jadwal->first(
            fn (JadwalPembayaran $j) => $j->status_jadwal !== StatusJadwal::Lunas
                && $j->tanggal_jatuh_tempo->toDateString() >= $perTanggal
        ) ?? $jadwal->first(fn (JadwalPembayaran $j) => $j->status_jadwal !== StatusJadwal::Lunas);

        return [
            'per_tanggal' => $perTanggal,
            'kontrak' => [
                'no_kontrak' => $kontrak->no_kontrak,
                'no_virtual_account' => $kontrak->no_virtual_account,
                'tanggal_realisasi' => $kontrak->tanggal_realisasi->toDateString(),
                'tanggal_mulai_cicil' => $kontrak->tanggal_mulai_cicil->toDateString(),
                'tanggal_jatuh_tempo' => $kontrak->tanggal_jatuh_tempo->toDateString(),
                'pinjaman' => $kontrak->pinjaman,
                'jasa_pinjaman' => $kontrak->jasa_pinjaman,
                'persen_jasa' => $kontrak->persen_jasa,
                'lama_angsuran' => $kontrak->lama_angsuran,
                'cicilan_per_bulan' => $kontrak->cicilan_per_bulan,
                'status_kontrak' => $kontrak->status_kontrak,
            ],
            'mitra' => [
                'id_mitra' => $kontrak->mitra->id_mitra,
                'nama_pemilik' => $kontrak->mitra->nama_pemilik,
                'nama_perusahaan' => $kontrak->mitra->nama_perusahaan,
                'alamat_usaha' => $kontrak->mitra->alamat_usaha,
                'no_telp' => $kontrak->mitra->no_telp,
                'sektor_usaha' => $kontrak->mitra->sektor_usaha,
                'status_binaan' => $kontrak->mitra->status_binaan,
            ],
            'jaminan' => $kontrak->jaminan->map(fn ($j) => [
                'jenis_jaminan' => $j->jenis_jaminan,
                'jaminan' => $j->jaminan,
            ])->all(),
            'jadwal' => $barisJadwal,
            'angsuran' => $barisAngsuran,
            'ringkasan' => [
                'total_pokok' => Uang::keDesimal($totalPokok),
                'total_jasa' => Uang::keDesimal($totalJasa),
                'pokok_terbayar' => Uang::keDesimal($pokokKumulatif),
                'jasa_terbayar' => Uang::keDesimal($jasaKumulatif),
                'saldo_pokok' => Uang::keDesimal($totalPokok - $pokokKumulatif),
                'saldo_jasa' => Uang::keDesimal($totalJasa - $jasaKumulatif),
                'saldo_total' => Uang::keDesimal($totalPokok - $pokokKumulatif + $totalJasa - $jasaKumulatif),
                'titipan_lebih_bayar' => Uang::keDesimal($titipan),
                'tunggakan' => Uang::keDesimal($posisi['tunggakan']),
                'jumlah_jadwal_tertunggak' => $posisi['jumlah_jadwal_tertunggak'],
                'telat_hari' => $posisi['telat_hari'],
                'status_kolektibilitas' => $posisi['status'],
                'tindakan_penagihan' => $posisi['tindakan_penagihan'],
                'jadwal_berikutnya' => $berikutnya === null ? null : [
                    'no' => $berikutnya->no,
                    'tanggal_jatuh_tempo' => $berikutnya->tanggal_jatuh_tempo->toDateString(),
                    'sisa' => $berikutnya->sisa(),
                ],
            ],
        ];
    }
}
