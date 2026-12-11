<?php

namespace App\Http\Controllers;

use App\Models\KritikSaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu Kritik & Saran: masukan dari Mitra Binaan dan tanggapan Staf Operasional.
 */
class KritikSaranController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->validate(['status' => ['nullable', Rule::in(['Baru', 'Ditanggapi'])]])['status'] ?? null;

        return view('kritik-saran', [
            'daftarKritik' => KritikSaran::query()->with('pengguna.kontrak')
                ->when($status, fn ($q) => $q->where('status', $status))
                ->orderByRaw("CASE WHEN status = 'Baru' THEN 0 ELSE 1 END")->orderByDesc('created_at')
                ->paginate(20)->withQueryString(),
            'status' => $status,
        ]);
    }

    /** Halaman form tanggapan untuk satu kritik/saran. */
    public function formTanggapi(KritikSaran $kritik): View
    {
        return view('kritik-saran', ['tanggapi' => $kritik->load('pengguna.kontrak')]);
    }

    public function tanggapi(Request $request, KritikSaran $kritik): RedirectResponse
    {
        $data = $request->validate(['tanggapan' => ['required', 'string', 'min:3', 'max:2000']]);

        $kritik->update([
            'tanggapan' => $data['tanggapan'],
            'status' => 'Ditanggapi',
            'ditanggapi_oleh' => $request->user()->id,
        ]);

        return redirect()->route('kritik-saran')->with('sukses', 'Tanggapan tersimpan dan dapat dibaca Mitra Binaan.');
    }
}
