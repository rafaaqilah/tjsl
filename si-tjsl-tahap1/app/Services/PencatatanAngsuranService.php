<?php

namespace App\Services;

use App\Domain\AlokasiCalculator;
use App\Domain\Uang;
use App\Enums\KomponenAlokasi;
use App\Enums\StatusJadwal;
use App\Enums\SumberAngsuran;
use App\Exceptions\TransaksiDitolakException;
use App\Models\AlokasiAngsuran;
use App\Models\Angsuran;
use App\Models\JadwalPembayaran;
use App\Models\KonfirmasiPembayaran;
use App\Models\KontrakPinjaman;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Pencatatan angsuran + alokasi + jurnal penerimaan dalam SATU transaksi database.
 *
 * Perlindungan pencatatan ganda (berlapis):
 * 1. Baris kontrak dan jadwal dikunci (lockForUpdate) selama alokasi.
 * 2. Angsuran dari konfirmasi dibuat dengan firstOrCreate berdasarkan id_konfirmasi (unique).
 * 3. referensi_mutasi unique di tabel angsuran: satu mutasi VA hanya bisa dipakai sekali.
 * 4. Alokasi ditulis dengan firstOrCreate pada composite unique (id_angsuran, id_jadwal, komponen).
 * 5. Jurnal otomatis unik per sumber (sumber_tipe + sumber_id).
 */
class PencatatanAngsuranService
{
    public function __construct(private readonly JurnalService $jurnal)
    {
    }

    /**
     * @param  array{nominal:string, tanggal:string, referensi_mutasi:string, tanggal_mutasi:string, pembayaran_bank?:?string, keterangan?:?string}  $data
     */
    public function catat(
        KontrakPinjaman $kontrak,
        array $data,
        SumberAngsuran $sumber,
        ?KonfirmasiPembayaran $konfirmasi = null,
        ?User $pencatat = null,
    ): Angsuran {
        if ($sumber === SumberAngsuran::Konfirmasi && $konfirmasi === null) {
            throw new TransaksiDitolakException('Angsuran dari konfirmasi wajib menyertakan konfirmasinya.');
        }

        $referensi = trim($data['referensi_mutasi'] ?? '');
        if ($referensi === '') {
            throw new TransaksiDitolakException('Referensi mutasi VA wajib diisi.');
        }

        $nominalSen = Uang::keSen($data['nominal']);
        if ($nominalSen <= 0) {
            throw new TransaksiDitolakException('Nominal angsuran harus lebih dari nol.');
        }

        return DB::transaction(function () use ($kontrak, $data, $sumber, $konfirmasi, $pencatat, $referensi, $nominalSen) {
            $kontrak = KontrakPinjaman::query()->with('mitra')->lockForUpdate()->findOrFail($kontrak->getKey());

            if ($konfirmasi !== null) {
                $ada = Angsuran::query()->where('id_konfirmasi', $konfirmasi->getKey())->first();
                if ($ada !== null) {
                    return $ada;
                }
            }

            $dipakai = Angsuran::query()->where('referensi_mutasi', $referensi)->lockForUpdate()->first();
            if ($dipakai !== null) {
                throw new TransaksiDitolakException(
                    "Referensi mutasi {$referensi} sudah dipakai untuk angsuran {$dipakai->no_kontrak} tanggal {$dipakai->tanggal->format('d-m-Y')}."
                );
            }

            $jadwal = JadwalPembayaran::query()
                ->where('no_kontrak', $kontrak->no_kontrak)
                ->orderBy('no')
                ->lockForUpdate()
                ->get();

            if ($jadwal->isEmpty()) {
                throw new TransaksiDitolakException("Kontrak {$kontrak->no_kontrak} belum memiliki jadwal angsuran.");
            }

            $hasil = AlokasiCalculator::alokasikan(
                $jadwal->map(fn (JadwalPembayaran $j) => [
                    'id' => $j->id_jadwal,
                    'no' => $j->no,
                    'tanggal_jatuh_tempo' => $j->tanggal_jatuh_tempo->toDateString(),
                    'sisa_jasa' => $j->sisaJasaSen(),
                    'sisa_pokok' => $j->sisaPokokSen(),
                ])->all(),
                $nominalSen,
                $data['tanggal'],
            );

            $atribut = [
                'no_kontrak' => $kontrak->no_kontrak,
                'sumber' => $sumber->value,
                'tanggal' => $data['tanggal'],
                'pokok' => Uang::keDesimal($hasil['total_pokok']),
                'jasa' => Uang::keDesimal($hasil['total_jasa']),
                'lebih_bayar' => Uang::keDesimal($hasil['sisa_lebih_bayar']),
                'jumlah' => Uang::keDesimal($nominalSen),
                'pembayaran_bank' => $data['pembayaran_bank'] ?? null,
                'referensi_mutasi' => $referensi,
                'tanggal_mutasi' => $data['tanggal_mutasi'],
                'status_identifikasi' => 'Teridentifikasi',
                'keterangan' => $data['keterangan'] ?? null,
                'dicatat_oleh' => $pencatat?->getKey(),
            ];

            $angsuran = $konfirmasi !== null
                ? Angsuran::firstOrCreate(['id_konfirmasi' => $konfirmasi->getKey()], $atribut)
                : Angsuran::create($atribut);

            if (! $angsuran->wasRecentlyCreated) {
                return $angsuran;
            }

            $perJadwal = $jadwal->keyBy('id_jadwal');

            foreach ($hasil['alokasi'] as $baris) {
                AlokasiAngsuran::firstOrCreate(
                    [
                        'id_angsuran' => $angsuran->id_angsuran,
                        'id_jadwal' => $baris['id_jadwal'],
                        'komponen' => $baris['komponen'],
                    ],
                    [
                        'kategori' => $baris['kategori'],
                        'nominal' => Uang::keDesimal($baris['nominal']),
                    ],
                );

                /** @var JadwalPembayaran $j */
                $j = $perJadwal[$baris['id_jadwal']];
                if ($baris['komponen'] === KomponenAlokasi::Jasa->value) {
                    $j->jasa_terbayar = Uang::keDesimal(Uang::keSen($j->jasa_terbayar) + $baris['nominal']);
                } else {
                    $j->pokok_terbayar = Uang::keDesimal(Uang::keSen($j->pokok_terbayar) + $baris['nominal']);
                }
            }

            foreach ($perJadwal as $j) {
                if (! $j->isDirty()) {
                    continue;
                }
                $sisa = $j->sisaPokokSen() + $j->sisaJasaSen();
                $terbayar = Uang::keSen($j->pokok_terbayar) + Uang::keSen($j->jasa_terbayar);
                $j->status_jadwal = match (true) {
                    $sisa === 0 => StatusJadwal::Lunas,
                    $terbayar > 0 => StatusJadwal::Sebagian,
                    default => StatusJadwal::BelumDibayar,
                };
                $j->save();
            }

            $jurnal = $this->jurnal->jurnalAngsuran($angsuran, $pencatat);
            $angsuran->forceFill(['no_bukti' => $jurnal->no_bukti])->save();

            $semuaLunas = $perJadwal->every(fn (JadwalPembayaran $j) => $j->status_jadwal === StatusJadwal::Lunas);
            if ($semuaLunas && $kontrak->status_kontrak !== 'Lunas') {
                $kontrak->update(['status_kontrak' => 'Lunas']);
            }

            return $angsuran->load('alokasi');
        });
    }
}
