<?php

namespace App\Http\Controllers\Tjsl;

use App\Http\Controllers\Controller;
use App\Models\KontrakPinjaman;
use App\Services\KartuPiutangService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class KartuPiutangController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
        ]);
        $cari = $data['cari'] ?? null;

        $kontrak = KontrakPinjaman::query()
            ->with('mitra:id_mitra,nama_pemilik,nama_perusahaan,lokasi')
            ->when($cari, function ($q) use ($cari) {
                $q->where(function ($w) use ($cari) {
                    $w->where('no_kontrak', 'like', '%'.$cari.'%')
                        ->orWhereHas('mitra', fn ($m) => $m->cari($cari));
                });
            })
            ->orderByRaw("CASE WHEN status_kontrak = 'Aktif' THEN 0 ELSE 1 END")
            ->orderBy('no_kontrak')
            ->paginate(20)
            ->withQueryString();

        return view('tjsl.kartu-piutang.index', ['kontrak' => $kontrak, 'cari' => $cari]);
    }

    public function show(KontrakPinjaman $kontrak, KartuPiutangService $kartuPiutang): View
    {
        Gate::authorize('lihatKartuPiutang', $kontrak);

        return view('tjsl.kartu-piutang.show', [
            'kartu' => $kartuPiutang->kartu($kontrak),
        ]);
    }
}
