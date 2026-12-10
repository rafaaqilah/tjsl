<?php

namespace App\Http\Controllers\Mitra;

use App\Enums\StatusKritikSaran;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mitra\KirimKritikSaranRequest;
use App\Models\KritikSaran;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KritikSaranController extends Controller
{
    public function index(Request $request): View
    {
        $kritikSaran = KritikSaran::query()
            ->milikMitra($request->user()->id_mitra)
            ->latest('id_kritik_saran')
            ->paginate(10);

        return view('mitra.kritik-saran.index', ['kritikSaran' => $kritikSaran]);
    }

    public function store(KirimKritikSaranRequest $request, NotifikasiService $notifikasi): RedirectResponse
    {
        $user = $request->user();

        $kritikSaran = KritikSaran::create([
            'id_mitra' => $user->id_mitra,
            'id_user' => $user->id_user,
            'jenis' => $request->validated('jenis'),
            'judul' => $request->validated('judul'),
            'isi' => $request->validated('isi'),
            'status' => StatusKritikSaran::Baru->value,
        ]);

        $notifikasi->kritikSaranBaru($kritikSaran);

        return redirect()->route('mitra.kritik-saran.index')
            ->with('status', 'Terima kasih. '.$kritikSaran->jenis.' Anda sudah kami terima.');
    }
}
