<?php

namespace App\Http\Controllers\Tjsl;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tjsl\TerbitkanSuratTagihRequest;
use App\Models\Kolektibilitas;
use App\Models\SuratTagih;
use App\Services\SuratTagihService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Menu Tunggakan & Surat Tagih (Staf Operasional). Daftar tunggakan diambil dari snapshot
 * kolektibilitas periode terakhir beserta tindakan penagihannya (telepon / surat / kunjungan).
 */
class SuratTagihController extends Controller
{
    public function index(): View
    {
        $periode = Kolektibilitas::query()->orderByDesc('tahun')->orderByDesc('bulan')->first(['tahun', 'bulan']);

        $tunggakan = $periode === null ? collect() : Kolektibilitas::query()
            ->periode($periode->tahun, $periode->bulan)
            ->where('tunggakan', '>', 0)
            ->with(['kontrak.mitra:id_mitra,nama_pemilik,alamat_usaha,lokasi,no_telp', 'suratTagih'])
            ->orderByDesc('telat')
            ->get();

        $suratTagih = SuratTagih::query()
            ->with('kontrak.mitra:id_mitra,nama_pemilik')
            ->latest('tanggal_surat')
            ->limit(50)
            ->get();

        return view('tjsl.surat-tagih.index', [
            'periode' => $periode === null ? null : sprintf('%04d-%02d', $periode->tahun, $periode->bulan),
            'tunggakan' => $tunggakan,
            'suratTagih' => $suratTagih,
        ]);
    }

    public function store(TerbitkanSuratTagihRequest $request, SuratTagihService $service): RedirectResponse
    {
        $kolektibilitas = Kolektibilitas::query()->findOrFail($request->validated('id_kolektibilitas'));

        $surat = $service->terbitkan(
            $kolektibilitas,
            $request->validated('no_surat'),
            $request->validated('tanggal_surat'),
            $request->user(),
        );

        return redirect()->route('tjsl.surat-tagih.index')
            ->with('status', "Surat tagih {$surat->no_surat} untuk {$surat->no_kontrak} diterbitkan.");
    }
}
