<?php

namespace App\Http\Controllers\Mitra;

use App\Domain\Uang;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mitra\KirimKonfirmasiRequest;
use App\Models\KonfirmasiPembayaran;
use App\Services\KartuPiutangService;
use App\Services\KonfirmasiPembayaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KonfirmasiPembayaranController extends Controller
{
    /**
     * Riwayat konfirmasi milik mitra yang login beserta statusnya.
     */
    public function index(Request $request): View
    {
        $idMitra = $request->user()->id_mitra;

        $konfirmasi = KonfirmasiPembayaran::query()
            ->milikMitra($idMitra)
            ->with('angsuran:id_angsuran,id_konfirmasi,no_kontrak,no_bukti')
            ->latest('id_konfirmasi')
            ->paginate(15);

        return view('mitra.konfirmasi.index', ['konfirmasi' => $konfirmasi]);
    }

    /**
     * Form konfirmasi. token_kirim baru dibuat setiap form dibuka (anti double-submit).
     */
    public function create(Request $request, KartuPiutangService $kartuPiutang): View
    {
        $mitra = $request->user()->mitra()->firstOrFail();
        $kontrak = $kartuPiutang->kontrakUtama($mitra);

        return view('mitra.konfirmasi.create', [
            'kontrak' => $kontrak,
            'tokenKirim' => (string) Str::uuid(),
            'batasUkuranKb' => (int) config('tjsl.bukti_pembayaran.maks_kb'),
        ]);
    }

    public function store(KirimKonfirmasiRequest $request, KonfirmasiPembayaranService $service): RedirectResponse
    {
        $konfirmasi = $service->kirim(
            $request->user(),
            $request->safe()->only(['tanggal', 'jumlah', 'pembayaran_bank', 'token_kirim']),
            $request->file('bukti'),
        );

        return redirect()
            ->route('mitra.konfirmasi.index')
            ->with('status', sprintf(
                'Konfirmasi transfer %s tanggal %s terkirim dengan status %s.',
                Uang::format($konfirmasi->jumlah),
                $konfirmasi->tanggal->format('d-m-Y'),
                $konfirmasi->status_verifikasi->value,
            ));
    }
}
