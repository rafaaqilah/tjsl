<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\KonfirmasiPembayaran;
use App\Services\KartuPiutangService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Beranda mitra: sisa pinjaman, jadwal, jatuh tempo, nomor VA (konteks proyek).
 */
class BerandaController extends Controller
{
    public function __invoke(Request $request, KartuPiutangService $kartuPiutang): View
    {
        $mitra = $request->user()->mitra()->firstOrFail();
        $kontrak = $kartuPiutang->kontrakUtama($mitra);
        $kartu = $kontrak === null ? null : $kartuPiutang->kartu($kontrak);

        $jadwalMendatang = $kartu === null ? [] : array_values(array_slice(array_filter(
            $kartu['jadwal'],
            fn (array $j) => $j['status'] !== 'Lunas',
        ), 0, 3));

        $konfirmasiTerakhir = KonfirmasiPembayaran::query()
            ->milikMitra($mitra->id_mitra)
            ->latest('id_konfirmasi')
            ->limit(5)
            ->get();

        return view('mitra.beranda', [
            'mitra' => $mitra,
            'kartu' => $kartu,
            'jadwalMendatang' => $jadwalMendatang,
            'konfirmasiTerakhir' => $konfirmasiTerakhir,
        ]);
    }
}
