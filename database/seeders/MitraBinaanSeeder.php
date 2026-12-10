<?php

namespace Database\Seeders;

use App\Enums\Peran;
use App\Models\Jaminan;
use App\Models\KontrakPinjaman;
use App\Models\MitraBinaan;
use App\Models\Proposal;
use App\Models\Survei;
use App\Models\User;
use App\Services\JadwalAngsuranService;
use App\Services\PenyaluranService;
use Illuminate\Database\Seeder;

/**
 * Tiga mitra ILUSTRASI (nama dan nomor kontrak dari permintaan pengguna; selebihnya ilustrasi):
 * - PK5089 Neni Tresnawati  – Perdagangan : skenario mitra lancar
 * - PK5108 Tedi Supriadi    – Jasa        : skenario mitra menunggak (kurang bayar, konfirmasi ditolak, konfirmasi menunggu)
 * - PK5112 Dasep Cahyo      – Industri    : skenario mitra lebih bayar
 *
 * Alur yang ditiru: proposal -> survei -> penilaian kelayakan Manager -> kontrak -> jaminan
 * -> akun mitra (username = kode kontrak) -> penyaluran oleh Staf Akuntansi
 * (jurnal penyaluran + jadwal angsuran dibuat sistem).
 */
class MitraBinaanSeeder extends Seeder
{
    public function run(JadwalAngsuranService $jadwal, PenyaluranService $penyaluran): void
    {
        $manager = User::where('username', 'manager01')->firstOrFail();
        $akuntansi = User::where('username', 'akt01')->firstOrFail();
        $sandi = (string) env('SEED_PASSWORD', 'Ilustrasi#2026');

        foreach ($this->data() as $d) {
            $mitra = MitraBinaan::updateOrCreate(['id_mitra' => $d['id_mitra']], [
                'nama_pemilik' => $d['nama_pemilik'],
                'nama_perusahaan' => $d['nama_perusahaan'],
                'alamat_rumah' => $d['alamat'],
                'alamat_usaha' => $d['alamat'],
                'lokasi' => $d['lokasi'],
                'sektor_usaha' => $d['sektor_usaha'],
                'no_telp' => $d['no_telp'],
                'no_ktp' => $d['no_ktp'],
                'mulai_usaha' => $d['mulai_usaha'],
                'status_binaan' => 'Aktif',
            ]);

            $proposal = Proposal::updateOrCreate(['id_proposal' => $d['id_proposal']], [
                'id_mitra' => $mitra->id_mitra,
                'tanggal_masuk' => $d['tanggal_proposal'],
                'status_proposal' => 'Layak',
                'jumlah_pengajuan' => $d['pinjaman'],
                'hasil_kelayakan' => 'Layak',
                'catatan_kelayakan' => 'Ilustrasi: usaha berjalan dan agunan memadai.',
                'dinilai_oleh' => $manager->id_user,
                'dinilai_pada' => $d['tanggal_kelayakan'].' 10:00:00',
            ]);

            Survei::updateOrCreate(['id_survei' => $d['id_survei']], [
                'id_proposal' => $proposal->id_proposal,
                'tanggal_survei' => $d['tanggal_survei'],
                'nama_petugas_survei' => 'Staf Operasional (Ilustrasi)',
                'nama_petugas_survei_2' => null,
                'keterangan' => 'Ilustrasi: lokasi usaha sesuai proposal.',
                'usulan_pinjaman' => $d['pinjaman'],
            ]);

            $ringkasan = $jadwal->hitungRingkasan($d['pinjaman'], $d['persen_jasa'], $d['lama'], $d['mulai_cicil']);

            $kontrak = KontrakPinjaman::updateOrCreate(['no_kontrak' => $d['no_kontrak']], [
                'id_mitra' => $mitra->id_mitra,
                'id_proposal' => $proposal->id_proposal,
                'tanggal_realisasi' => $d['tanggal_realisasi'],
                'tanggal_mulai_cicil' => $d['mulai_cicil'],
                'tanggal_jatuh_tempo' => $ringkasan['tanggal_jatuh_tempo'],
                'pinjaman' => $d['pinjaman'],
                'jasa_pinjaman' => $ringkasan['jasa_pinjaman'],
                'persen_jasa' => $d['persen_jasa'],
                'lama_angsuran' => $d['lama'],
                'cicilan_per_bulan' => $ringkasan['cicilan_per_bulan'],
                'tahun_salur' => (int) substr($d['tanggal_realisasi'], 0, 4),
                'no_virtual_account' => $d['no_virtual_account'],
                'kel_kondite' => 'Normal',
                'status_kontrak' => 'Aktif',
            ]);

            Jaminan::firstOrCreate(['no_kontrak' => $kontrak->no_kontrak, 'jaminan' => $d['jaminan']], [
                'tanggal_masuk' => $d['tanggal_realisasi'],
                'jenis_jaminan' => $d['jenis_jaminan'],
                'keterangan' => 'Ilustrasi',
                'tempat_simpan' => 'Lemari arsip Unit TJSL (ilustrasi)',
                'alamat_simpan' => 'Kantor Unit TJSL (ilustrasi)',
            ]);

            $akun = User::firstOrCreate(['username' => $kontrak->no_kontrak], [
                'id_mitra' => $mitra->id_mitra,
                'nama' => $mitra->nama_pemilik,
                'password' => $sandi,
                'aktif' => true,
                'harus_ganti_password' => true,
            ]);
            $akun->syncRoles([Peran::MitraBinaan->value]);

            if (! $kontrak->sudahDisalurkan()) {
                $penyaluran->salurkan($kontrak, [
                    'tanggal_transfer' => $d['tanggal_realisasi'],
                    'jumlah' => $d['pinjaman'],
                    'bank_tujuan' => 'Bank Ilustrasi',
                    'no_rekening' => $d['rekening_mitra'],
                    'atas_nama' => $mitra->nama_pemilik,
                    'no_bg' => null,
                ], $akuntansi);
            }
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function data(): array
    {
        return [
            [
                'id_mitra' => 'MB-0001',
                'id_proposal' => 'PRP-2025-001',
                'id_survei' => 'SRV-2025-001',
                'no_kontrak' => 'PK5089',
                'nama_pemilik' => 'Neni Tresnawati',
                'nama_perusahaan' => 'Warung Neni (Ilustrasi)',
                'alamat' => 'Bandung (alamat ilustrasi)',
                'lokasi' => 'Kota Bandung',
                'sektor_usaha' => 'Perdagangan',
                'no_telp' => '0800-0000-5089',
                'no_ktp' => '0000000000005089',
                'mulai_usaha' => '2018-01-01',
                'tanggal_proposal' => '2025-11-03',
                'tanggal_survei' => '2025-11-17',
                'tanggal_kelayakan' => '2025-12-01',
                'tanggal_realisasi' => '2026-01-05',
                'mulai_cicil' => '2026-01-10',
                'pinjaman' => '12000000.00',
                'persen_jasa' => '6.00',
                'lama' => 12,
                'no_virtual_account' => '9999000000005089',
                'rekening_mitra' => '0000-ILUSTRASI-5089',
                'jenis_jaminan' => 'BPKB',
                'jaminan' => 'BPKB sepeda motor (ilustrasi)',
            ],
            [
                'id_mitra' => 'MB-0002',
                'id_proposal' => 'PRP-2026-001',
                'id_survei' => 'SRV-2026-001',
                'no_kontrak' => 'PK5108',
                'nama_pemilik' => 'Tedi Supriadi',
                'nama_perusahaan' => 'Jasa Tedi (Ilustrasi)',
                'alamat' => 'Bandung (alamat ilustrasi)',
                'lokasi' => 'Kabupaten Bandung',
                'sektor_usaha' => 'Jasa',
                'no_telp' => '0800-0000-5108',
                'no_ktp' => '0000000000005108',
                'mulai_usaha' => '2020-06-01',
                'tanggal_proposal' => '2026-01-12',
                'tanggal_survei' => '2026-01-26',
                'tanggal_kelayakan' => '2026-02-09',
                'tanggal_realisasi' => '2026-02-20',
                'mulai_cicil' => '2026-03-10',
                'pinjaman' => '24000000.00',
                'persen_jasa' => '6.00',
                'lama' => 24,
                'no_virtual_account' => '9999000000005108',
                'rekening_mitra' => '0000-ILUSTRASI-5108',
                'jenis_jaminan' => 'Sertifikat',
                'jaminan' => 'Sertifikat tanah (ilustrasi)',
            ],
            [
                'id_mitra' => 'MB-0003',
                'id_proposal' => 'PRP-2026-002',
                'id_survei' => 'SRV-2026-002',
                'no_kontrak' => 'PK5112',
                'nama_pemilik' => 'Dasep Cahyo',
                'nama_perusahaan' => 'Industri Dasep (Ilustrasi)',
                'alamat' => 'Cimahi (alamat ilustrasi)',
                'lokasi' => 'Kota Cimahi',
                'sektor_usaha' => 'Industri',
                'no_telp' => '0800-0000-5112',
                'no_ktp' => '0000000000005112',
                'mulai_usaha' => '2016-03-01',
                'tanggal_proposal' => '2026-04-06',
                'tanggal_survei' => '2026-04-20',
                'tanggal_kelayakan' => '2026-05-04',
                'tanggal_realisasi' => '2026-05-20',
                'mulai_cicil' => '2026-06-10',
                'pinjaman' => '18000000.00',
                'persen_jasa' => '6.00',
                'lama' => 18,
                'no_virtual_account' => '9999000000005112',
                'rekening_mitra' => '0000-ILUSTRASI-5112',
                'jenis_jaminan' => 'BPKB',
                'jaminan' => 'BPKB mobil bak terbuka (ilustrasi)',
            ],
        ];
    }
}
