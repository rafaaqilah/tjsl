<?php

namespace App\Http\Controllers\Tjsl;

use App\Domain\Uang;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tjsl\SalurkanDanaRequest;
use App\Models\KontrakPinjaman;
use App\Models\Penyaluran;
use App\Services\PenyaluranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Penyaluran dana oleh Staf Akuntansi (konteks proyek): jurnal penyaluran dan jadwal angsuran
 * dibuat otomatis oleh PenyaluranService.
 */
class PenyaluranController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);
        $tahun = (int) ($data['tahun'] ?? now()->year);

        $penyaluran = Penyaluran::query()
            ->tahun($tahun)
            ->with('kontrak.mitra:id_mitra,nama_pemilik,nama_perusahaan,alamat_usaha')
            ->orderBy('tanggal_transfer')
            ->get();

        $totalSen = 0;
        foreach ($penyaluran as $p) {
            $totalSen += Uang::keSen($p->jumlah);
        }

        return view('tjsl.penyaluran.index', [
            'tahun' => $tahun,
            'penyaluran' => $penyaluran,
            'total' => Uang::keDesimal($totalSen),
        ]);
    }

    public function create(): View
    {
        $kontrak = KontrakPinjaman::query()
            ->aktif()
            ->whereDoesntHave('penyaluran')
            ->with(['mitra:id_mitra,nama_pemilik,nama_perusahaan', 'jaminan:id_jaminan,no_kontrak'])
            ->orderBy('no_kontrak')
            ->get();

        return view('tjsl.penyaluran.create', ['kontrak' => $kontrak]);
    }

    public function store(SalurkanDanaRequest $request, PenyaluranService $service): RedirectResponse
    {
        $kontrak = KontrakPinjaman::query()->findOrFail($request->validated('no_kontrak'));

        $penyaluran = $service->salurkan($kontrak, [
            'tanggal_transfer' => $request->validated('tanggal_transfer'),
            'jumlah' => (string) $request->validated('jumlah'),
            'bank_tujuan' => $request->validated('bank_tujuan'),
            'no_rekening' => $request->validated('no_rekening'),
            'atas_nama' => $request->validated('atas_nama'),
            'no_bg' => $request->validated('no_bg'),
        ], $request->user());

        return redirect()->route('tjsl.penyaluran.index', ['tahun' => $penyaluran->tanggal_transfer->year])
            ->with('status', sprintf(
                'Dana %s untuk %s disalurkan. Jurnal %s dan jadwal angsuran sudah dibuat.',
                Uang::format($penyaluran->jumlah),
                $kontrak->no_kontrak,
                $penyaluran->no_bukti,
            ));
    }
}
