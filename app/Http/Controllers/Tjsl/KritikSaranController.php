<?php

namespace App\Http\Controllers\Tjsl;

use App\Enums\StatusKritikSaran;
use App\Exceptions\TransaksiDitolakException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tjsl\TanggapiKritikSaranRequest;
use App\Models\KritikSaran;
use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KritikSaranController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::enum(StatusKritikSaran::class)],
        ]);
        $status = StatusKritikSaran::tryFrom($data['status'] ?? '') ?? StatusKritikSaran::Baru;

        $kritikSaran = KritikSaran::query()
            ->where('status', $status->value)
            ->with(['mitra:id_mitra,nama_pemilik,nama_perusahaan', 'penanggap:id_user,nama'])
            ->latest('id_kritik_saran')
            ->paginate(15)
            ->withQueryString();

        return view('tjsl.kritik-saran.index', [
            'kritikSaran' => $kritikSaran,
            'statusAktif' => $status,
        ]);
    }

    public function tanggapi(TanggapiKritikSaranRequest $request, KritikSaran $kritikSaran): RedirectResponse
    {
        if ($kritikSaran->status === StatusKritikSaran::Ditanggapi) {
            throw new TransaksiDitolakException('Kritik/saran ini sudah ditanggapi.');
        }

        $kritikSaran->update([
            'tanggapan' => $request->validated('tanggapan'),
            'status' => StatusKritikSaran::Ditanggapi->value,
            'ditanggapi_oleh' => $request->user()->id_user,
            'ditanggapi_pada' => now(),
        ]);

        Notifikasi::query()
            ->where('tipe', Notifikasi::TIPE_KRITIK_SARAN_BARU)
            ->where('referensi_id', (string) $kritikSaran->getKey())
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);

        return redirect()->route('tjsl.kritik-saran.index')->with('status', 'Tanggapan terkirim ke mitra.');
    }
}
