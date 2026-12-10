<?php

namespace App\Http\Controllers\Tjsl;

use App\Exceptions\TransaksiDitolakException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tjsl\NilaiKelayakanRequest;
use App\Models\Proposal;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Penilaian kelayakan oleh Manager. Bila nanti diputuskan Manager murni view only
 * (PRD Temuan 8), route ini dipindah ke role Staf Operasional.
 */
class PenilaianKelayakanController extends Controller
{
    public function index(): View
    {
        $menunggu = Proposal::query()
            ->menungguPenilaian()
            ->with(['mitra', 'survei'])
            ->orderBy('tanggal_masuk')
            ->get();

        $terakhir = Proposal::query()
            ->whereNotNull('hasil_kelayakan')
            ->with(['mitra:id_mitra,nama_pemilik', 'penilai:id_user,nama'])
            ->latest('dinilai_pada')
            ->limit(20)
            ->get();

        return view('tjsl.kelayakan.index', [
            'menunggu' => $menunggu,
            'terakhir' => $terakhir,
        ]);
    }

    public function store(NilaiKelayakanRequest $request, Proposal $proposal): RedirectResponse
    {
        if ($proposal->hasil_kelayakan !== null) {
            throw new TransaksiDitolakException("Proposal {$proposal->id_proposal} sudah dinilai.");
        }

        if ($proposal->status_proposal !== 'Disurvei' || ! $proposal->survei()->exists()) {
            throw new TransaksiDitolakException("Proposal {$proposal->id_proposal} belum selesai disurvei.");
        }

        $hasil = $request->validated('hasil_kelayakan');

        $proposal->update([
            'hasil_kelayakan' => $hasil,
            'status_proposal' => $hasil,
            'catatan_kelayakan' => $request->validated('catatan_kelayakan'),
            'dinilai_oleh' => $request->user()->id_user,
            'dinilai_pada' => now(),
        ]);

        return redirect()->route('tjsl.kelayakan.index')
            ->with('status', "Proposal {$proposal->id_proposal} dinilai {$hasil}.");
    }
}
