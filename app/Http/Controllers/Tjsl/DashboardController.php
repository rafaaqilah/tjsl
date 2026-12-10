<?php

namespace App\Http\Controllers\Tjsl;

use App\Domain\Uang;
use App\Enums\StatusKolektibilitas;
use App\Http\Controllers\Controller;
use App\Models\Angsuran;
use App\Models\JadwalPembayaran;
use App\Models\Kolektibilitas;
use App\Models\KonfirmasiPembayaran;
use App\Models\KontrakPinjaman;
use App\Models\KritikSaran;
use App\Models\Penyaluran;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $periodeIni = now()->format('Y-m');
        $kemarin = now()->subDay()->toDateString();

        $ringkasan = [
            'konfirmasi_menunggu' => KonfirmasiPembayaran::query()->menungguVerifikasi()->count(),
            'kritik_saran_baru' => KritikSaran::query()->baru()->count(),
            'kontrak_aktif' => KontrakPinjaman::query()->aktif()->count(),
            'kontrak_menunggak' => JadwalPembayaran::query()->tertunggak($kemarin)->distinct()->count('no_kontrak'),
            'penyaluran_bulan_ini' => Uang::keDesimal(Uang::dariAgregat(Penyaluran::query()->periode($periodeIni)->sum('jumlah'))),
            'penerimaan_bulan_ini' => Uang::keDesimal(Uang::dariAgregat(Angsuran::query()->periode($periodeIni)->sum('jumlah'))),
            'pengguna_aktif' => User::query()->aktif()->count(),
        ];

        $periodeKolek = Kolektibilitas::query()
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->first(['tahun', 'bulan']);

        $sebaranKolek = [];
        foreach (StatusKolektibilitas::cases() as $status) {
            $sebaranKolek[$status->value] = ['jumlah' => 0, 'saldo' => '0.00', 'warna' => $status->warnaBadge()];
        }

        if ($periodeKolek !== null) {
            $baris = Kolektibilitas::query()
                ->periode($periodeKolek->tahun, $periodeKolek->bulan)
                ->get(['status_kolek', 'jumlah_saldo']);

            foreach ($baris as $b) {
                $kunci = $b->status_kolek->value;
                $sebaranKolek[$kunci]['jumlah']++;
                $sebaranKolek[$kunci]['saldo'] = Uang::keDesimal(
                    Uang::keSen($sebaranKolek[$kunci]['saldo']) + Uang::keSen($b->jumlah_saldo)
                );
            }
        }

        return view('tjsl.dashboard', [
            'peran' => $request->user()->peran(),
            'ringkasan' => $ringkasan,
            'periodeKolektibilitas' => $periodeKolek === null ? null : sprintf('%04d-%02d', $periodeKolek->tahun, $periodeKolek->bulan),
            'sebaranKolektibilitas' => $sebaranKolek,
        ]);
    }
}
