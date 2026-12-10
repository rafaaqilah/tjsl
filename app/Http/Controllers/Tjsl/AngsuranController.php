<?php

namespace App\Http\Controllers\Tjsl;

use App\Domain\Uang;
use App\Enums\SumberAngsuran;
use App\Exceptions\TransaksiDitolakException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tjsl\CatatAngsuranManualRequest;
use App\Models\Angsuran;
use App\Models\KontrakPinjaman;
use App\Services\PencatatanAngsuranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menu Cicilan Angsuran dan Rekap Penerimaan (Staf Operasional; Akuntansi dan Manager melihat).
 */
class AngsuranController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'periode' => ['nullable', 'date_format:Y-m'],
        ]);
        $periode = $data['periode'] ?? now()->format('Y-m');

        $angsuran = Angsuran::query()
            ->periode($periode)
            ->with('kontrak.mitra:id_mitra,nama_pemilik,nama_perusahaan,lokasi')
            ->orderBy('tanggal')
            ->orderBy('id_angsuran')
            ->get();

        $total = ['pokok' => 0, 'jasa' => 0, 'lebih_bayar' => 0, 'jumlah' => 0];
        foreach ($angsuran as $a) {
            foreach (array_keys($total) as $kolom) {
                $total[$kolom] += Uang::keSen($a->{$kolom});
            }
        }

        return view('tjsl.angsuran.index', [
            'periode' => $periode,
            'angsuran' => $angsuran,
            'total' => array_map(fn (int $sen) => Uang::keDesimal($sen), $total),
        ]);
    }

    /**
     * Form pencatatan manual untuk transfer VA tanpa konfirmasi mitra (PRD Temuan 3).
     */
    public function create(): View
    {
        return view('tjsl.angsuran.create', [
            'kontrak' => KontrakPinjaman::query()
                ->aktif()
                ->with('mitra:id_mitra,nama_pemilik')
                ->orderBy('no_kontrak')
                ->get(['no_kontrak', 'id_mitra', 'no_virtual_account', 'cicilan_per_bulan']),
        ]);
    }

    public function store(CatatAngsuranManualRequest $request, PencatatanAngsuranService $pencatatan): RedirectResponse
    {
        $kontrak = KontrakPinjaman::query()->findOrFail($request->validated('no_kontrak'));

        if ($kontrak->status_kontrak !== 'Aktif') {
            throw new TransaksiDitolakException("Kontrak {$kontrak->no_kontrak} sudah lunas.");
        }

        $angsuran = $pencatatan->catat($kontrak, [
            'nominal' => (string) $request->validated('nominal'),
            'tanggal' => $request->validated('tanggal_mutasi'),
            'referensi_mutasi' => $request->validated('referensi_mutasi'),
            'tanggal_mutasi' => $request->validated('tanggal_mutasi'),
            'pembayaran_bank' => $request->validated('pembayaran_bank'),
            'keterangan' => $request->validated('keterangan'),
        ], SumberAngsuran::Manual, null, $request->user());

        return redirect()
            ->route('tjsl.angsuran.index', ['periode' => $angsuran->tanggal->format('Y-m')])
            ->with('status', sprintf(
                'Angsuran %s untuk %s dicatat (bukti jurnal %s).',
                Uang::format($angsuran->jumlah),
                $angsuran->no_kontrak,
                $angsuran->no_bukti,
            ));
    }
}
