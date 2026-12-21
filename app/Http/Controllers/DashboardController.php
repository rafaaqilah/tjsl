<?php

namespace App\Http\Controllers;

use App\Models\Jurnal;
use App\Models\Konfirmasi;
use App\Models\KritikSaran;
use App\Models\Proposal;
use App\Models\User;
use App\Support\Fungsi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menu Dashboard Tim TJSL: uang masuk hari ini dan bulan ini (langsung dari jurnal),
 * kolektibilitas per wilayah, pekerjaan yang menunggu, dan pintasan entry.
 */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $hariIni = now()->toDateString();
        $awalBulan = now()->startOfMonth()->toDateString();
        $akunPiutang = config('tjsl.akun.piutang');
        $akunJasa = config('tjsl.akun.pendapatan_jasa');

        $uangMasuk = Jurnal::query()
            ->where('jenis', 'Angsuran')
            ->whereBetween('tanggal', [$awalBulan, $hariIni])
            ->with('detail')
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->get();

        // Nilai bersih per jurnal cicilan (pembalik koreksi bernilai minus)
        $jumlahMasuk = fn ($daftar) => $daftar->sum(fn (Jurnal $j) => Fungsi::rincianCicilan($j)['jumlah']);
        $bagian = fn ($daftar, $kode) => $daftar->sum(fn (Jurnal $j) => $j->detail->where('kode_akun', $kode)->sum(fn ($d) => Fungsi::sen($d->kredit) - Fungsi::sen($d->debet)));

        $semua = Fungsi::daftarPosisi($hariIni)->filter(fn ($b) => $b['posisi']['disalurkan'] && ! $b['posisi']['lunas']);

        $perKolektibilitas = collect(array_keys(config('tjsl.kolektibilitas')))->mapWithKeys(fn ($k) => [$k => [
            'jumlah' => $semua->where('posisi.kolektibilitas', $k)->count(),
            'saldo' => $semua->where('posisi.kolektibilitas', $k)->sum('posisi.saldo_pokok'),
        ]]);

        $perProvinsi = $semua->groupBy(fn ($b) => $b['kontrak']->provinsi)->map(fn ($g) => [
            'jumlah' => $g->count(),
            'saldo' => $g->sum('posisi.saldo_pokok'),
            'tunggakan' => $g->sum('posisi.tunggakan'),
            'lancar' => $g->where('posisi.kolektibilitas', 'Lancar')->sum('posisi.saldo_pokok'),
        ])->sortKeys();

        return view('dashboard', [
            'hariIni' => $uangMasuk->filter(fn ($j) => $j->tanggal->toDateString() === $hariIni),
            'masukHariIni' => $jumlahMasuk($uangMasuk->filter(fn ($j) => $j->tanggal->toDateString() === $hariIni)),
            'masukBulanIni' => $jumlahMasuk($uangMasuk),
            'pokokBulanIni' => $bagian($uangMasuk, $akunPiutang),
            'jasaBulanIni' => $bagian($uangMasuk, $akunJasa),
            'transaksiTerakhir' => $uangMasuk->take(8),
            'perKolektibilitas' => $perKolektibilitas,
            'perProvinsi' => $perProvinsi,
            'totalSaldo' => $semua->sum('posisi.saldo_pokok'),
            'totalTunggakan' => $semua->sum('posisi.tunggakan'),
            'menunggak' => $semua->filter(fn ($b) => $b['posisi']['tunggakan'] > 0)
                ->sortByDesc(fn ($b) => $b['posisi']['telat'])->take(6),
            'tugas' => $this->hitungTugas($request->user()),
            'manager' => $this->ringkasanManager($request->user()),
        ]);
    }

    /** Angka tambahan untuk dashboard Manager: kinerja program dan penerimaan per bulan tahun berjalan. */
    private function ringkasanManager(User $pengguna): ?array
    {
        if (! $pengguna->punyaPeran(User::MANAGER)) {
            return null;
        }

        $tahun = now()->year;
        $kinerja = Fungsi::laporanKinerja(now()->toDateString());
        $angsuran = Jurnal::query()->where('jenis', 'Angsuran')->whereYear('tanggal', $tahun)->with('detail')->get();
        $perBulan = collect(range(1, 12))->mapWithKeys(fn ($b) => [$b => $angsuran
            ->filter(fn ($j) => (int) $j->tanggal->month === $b)
            ->sum(fn ($j) => Fungsi::rincianCicilan($j)['jumlah'])]);

        return [
            'tahun' => $tahun,
            'penerimaan_tahun' => $perBulan->sum(),
            'per_bulan' => $perBulan,
            'disalurkan' => $kinerja['jumlah_disalurkan'],
            'persen_kolektibilitas' => $kinerja['persen_kolektibilitas'],
            'skor_kolektibilitas' => $kinerja['skor_kolektibilitas'],
            'persen_efektivitas' => $kinerja['persen_efektivitas'],
            'skor_efektivitas' => $kinerja['skor_efektivitas'],
        ];
    }

    /** Angka badge untuk menu dan lonceng (diperiksa berkala lewat Alpine). */
    public function badge(Request $request): JsonResponse
    {
        return response()->json($this->hitungTugas($request->user()));
    }

    /** @return array<string, int> */
    private function hitungTugas(User $pengguna): array
    {
        $tugas = ['verifikasi' => 0, 'kritik-saran' => 0, 'proposal' => 0, 'tagihan' => 0];

        // Manager hanya melihat dashboard dan laporan, tidak ada pekerjaan yang ditindaklanjuti
        if ($pengguna->punyaPeran(User::MANAGER)) {
            return $tugas + ['total' => 0];
        }

        if ($pengguna->punyaPeran(User::OPERASIONAL, User::AKUNTANSI)) {
            $tugas['verifikasi'] = Konfirmasi::query()->where('status', 'Menunggu')->count();
        }
        $tugas['kritik-saran'] = KritikSaran::query()->where('status', 'Baru')->count();
        $tugas['total'] = array_sum($tugas);

        return $tugas;
    }
}
