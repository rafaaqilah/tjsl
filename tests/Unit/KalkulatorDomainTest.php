<?php

namespace Tests\Unit;

use App\Domain\AlokasiCalculator;
use App\Domain\JadwalCalculator;
use App\Domain\KolektibilitasCalculator;
use App\Domain\Uang;
use PHPUnit\Framework\TestCase;

/**
 * Uji logika murni (tanpa database): jadwal, alokasi pembayaran, kolektibilitas.
 * Angka mengikuti skenario seeder ilustrasi (PK5089, PK5108, PK5112).
 */
class KalkulatorDomainTest extends TestCase
{
    private const BATAS_KOLEK = ['lancar_maks_hari' => 30, 'kurang_lancar_maks_hari' => 90, 'diragukan_maks_hari' => 180];

    private const BATAS_TAGIH = ['surat_mulai_bulan' => 3, 'kunjungan_lebih_dari_bulan' => 6];

    /**
     * @return array<int, array<string, mixed>>
     */
    private function jadwal(string $pinjaman, int $lama, string $mulai, string $persen = '6.00'): array
    {
        $hasil = [];
        foreach (JadwalCalculator::hitung($pinjaman, $persen, $lama, $mulai) as $i => $r) {
            $hasil[] = [
                'id' => $i + 1,
                'no' => $r['no'],
                'tanggal_jatuh_tempo' => $r['tanggal_jatuh_tempo'],
                'pokok' => Uang::keSen($r['pokok']),
                'jasa' => Uang::keSen($r['jasa']),
                'sisa_pokok' => Uang::keSen($r['pokok']),
                'sisa_jasa' => Uang::keSen($r['jasa']),
            ];
        }

        return $hasil;
    }

    /**
     * @param  array<int, array<string, mixed>>  $jadwal
     * @return array<string, mixed>
     */
    private function bayar(array &$jadwal, string $nominal, string $tanggal): array
    {
        $hasil = AlokasiCalculator::alokasikan($jadwal, Uang::keSen($nominal), $tanggal);
        foreach ($hasil['alokasi'] as $a) {
            foreach ($jadwal as &$j) {
                if ($j['id'] === $a['id_jadwal']) {
                    $j[$a['komponen'] === 'jasa' ? 'sisa_jasa' : 'sisa_pokok'] -= $a['nominal'];
                }
            }
            unset($j);
        }

        return $hasil;
    }

    public function test_konversi_uang_tanpa_float(): void
    {
        $this->assertSame(123450, Uang::keSen('1234.5'));
        $this->assertSame('1234.05', Uang::keDesimal(123405));
        $this->assertSame(123451, Uang::dariAgregat('1234.505'));
        $this->assertSame('Rp1.060.000', Uang::format('1060000.00'));
    }

    public function test_jadwal_total_pokok_sama_dengan_pinjaman_dan_tanggal_akhir_bulan_aman(): void
    {
        $baris = JadwalCalculator::hitung('10000000.00', '7.00', 7, '2026-01-31');
        $total = array_sum(array_map(fn ($b) => Uang::keSen($b['pokok']), $baris));

        $this->assertSame(1000000000, $total);
        $this->assertSame('2026-02-28', $baris[1]['tanggal_jatuh_tempo']);
        $this->assertSame('2026-03-31', $baris[2]['tanggal_jatuh_tempo']);
    }

    public function test_kurang_bayar_mendahulukan_jasa_lalu_sisanya_tunggakan(): void
    {
        $tedi = $this->jadwal('24000000.00', 24, '2026-03-10');
        foreach (['2026-03-10', '2026-04-10', '2026-05-10', '2026-06-10'] as $t) {
            $this->bayar($tedi, '1120000.00', $t);
        }

        $hasil = $this->bayar($tedi, '500000.00', '2026-07-10');
        $this->assertSame('jasa', $hasil['alokasi'][0]['komponen']);
        $this->assertSame(12000000, $hasil['total_jasa']);
        $this->assertSame(38000000, $hasil['total_pokok']);

        $posisi = KolektibilitasCalculator::hitung($tedi, '2026-11-30', self::BATAS_KOLEK, self::BATAS_TAGIH);
        $this->assertSame(5, $posisi['jumlah_jadwal_tertunggak']);
        $this->assertSame(510000000, $posisi['tunggakan']);
        $this->assertSame(143, $posisi['telat_hari']);
        $this->assertSame('Diragukan', $posisi['status']);
        $this->assertSame('Surat Peringatan', $posisi['tindakan_penagihan']);
    }

    public function test_pembayaran_tunggakan_mengambil_jasa_semua_jadwal_sebelum_pokok(): void
    {
        $tedi = $this->jadwal('24000000.00', 24, '2026-03-10');
        foreach (['2026-03-10', '2026-04-10', '2026-05-10', '2026-06-10'] as $t) {
            $this->bayar($tedi, '1120000.00', $t);
        }
        $this->bayar($tedi, '500000.00', '2026-07-10');

        $hasil = $this->bayar($tedi, '1120000.00', '2026-12-08');

        $this->assertSame(60000000, $hasil['total_jasa']);
        $urutan = array_column($hasil['alokasi'], 'komponen');
        $posisiPokokPertama = array_search('pokok', $urutan, true);
        $this->assertNotContains('jasa', array_slice($urutan, (int) $posisiPokokPertama));
    }

    public function test_lebih_bayar_dialokasikan_ke_jadwal_berikutnya(): void
    {
        $dasep = $this->jadwal('18000000.00', 18, '2026-06-10');
        foreach (['2026-06-10', '2026-07-10', '2026-08-10', '2026-09-10'] as $t) {
            $this->bayar($dasep, '1090000.00', $t);
        }

        $hasil = $this->bayar($dasep, '2500000.00', '2026-10-09');
        $dimuka = array_values(array_filter($hasil['alokasi'], fn ($a) => $a['kategori'] === 'dimuka'));

        $this->assertCount(4, $dimuka);
        $this->assertSame(6, $dimuka[0]['no']);
        $this->assertSame(7, $dimuka[3]['no']);
        $this->assertSame(23000000, $dimuka[3]['nominal']);
        $this->assertSame(0, $hasil['sisa_lebih_bayar']);
    }

    public function test_sisa_setelah_semua_jadwal_lunas_menjadi_titipan(): void
    {
        $kecil = $this->jadwal('1000000.00', 1, '2026-01-10', '0.00');
        $hasil = $this->bayar($kecil, '1200000.00', '2026-01-10');

        $this->assertSame(20000000, $hasil['sisa_lebih_bayar']);
    }
}
