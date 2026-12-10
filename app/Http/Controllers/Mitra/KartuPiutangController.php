<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Services\KartuPiutangService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Kartu piutang milik mitra yang login (lihat; cetak PDF di Tahap 4).
 * Kontrak diturunkan dari sesi, bukan dari parameter URL (PRD 3.2).
 */
class KartuPiutangController extends Controller
{
    public function __invoke(Request $request, KartuPiutangService $kartuPiutang): View
    {
        $mitra = $request->user()->mitra()->firstOrFail();
        $kontrak = $kartuPiutang->kontrakUtama($mitra);

        abort_if($kontrak === null, 404, 'Anda belum memiliki kontrak pinjaman.');

        return view('mitra.kartu-piutang', [
            'kartu' => $kartuPiutang->kartu($kontrak),
        ]);
    }
}
