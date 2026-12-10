<?php

namespace App\Http\Controllers\Tjsl;

use App\Domain\Uang;
use App\Enums\StatusKolektibilitas;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tjsl\HitungKolektibilitasRequest;
use App\Http\Requests\Tjsl\TetapkanKolektibilitasRequest;
use App\Models\Kolektibilitas;
use App\Services\KolektibilitasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KolektibilitasController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'bulan' => ['nullable', 'integer', 'min:1', 'max:12'],
            'status' => ['nullable', Rule::enum(StatusKolektibilitas::class)],
        ]);

        if (isset($data['tahun'], $data['bulan'])) {
            $tahun = (int) $data['tahun'];
            $bulan = (int) $data['bulan'];
        } else {
            $terakhir = Kolektibilitas::query()->orderByDesc('tahun')->orderByDesc('bulan')->first(['tahun', 'bulan']);
            $tahun = $terakhir?->tahun ?? now()->subMonthNoOverflow()->year;
            $bulan = $terakhir?->bulan ?? now()->subMonthNoOverflow()->month;
        }

        $status = StatusKolektibilitas::tryFrom($data['status'] ?? '');

        $semua = Kolektibilitas::query()
            ->periode($tahun, $bulan)
            ->with(['kontrak.mitra:id_mitra,nama_pemilik,lokasi,sektor_usaha', 'penetap:id_user,nama'])
            ->orderBy('no_kontrak')
            ->get();

        $sebaran = [];
        foreach (StatusKolektibilitas::cases() as $s) {
            $sebaran[$s->value] = ['jumlah' => 0, 'saldo' => 0, 'warna' => $s->warnaBadge()];
        }
        foreach ($semua as $k) {
            $sebaran[$k->status_kolek->value]['jumlah']++;
            $sebaran[$k->status_kolek->value]['saldo'] += Uang::keSen($k->jumlah_saldo);
        }
        foreach ($sebaran as $kunci => $isi) {
            $sebaran[$kunci]['saldo'] = Uang::keDesimal($isi['saldo']);
        }

        return view('tjsl.kolektibilitas.index', [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'statusFilter' => $status,
            'kolektibilitas' => $status === null ? $semua : $semua->filter(fn (Kolektibilitas $k) => $k->status_kolek === $status)->values(),
            'sebaran' => $sebaran,
        ]);
    }

    public function hitung(HitungKolektibilitasRequest $request, KolektibilitasService $service): RedirectResponse
    {
        $tahun = (int) $request->validated('tahun');
        $bulan = (int) $request->validated('bulan');

        $hasil = $service->hitungPeriode($tahun, $bulan);

        return redirect()->route('tjsl.kolektibilitas.index', ['tahun' => $tahun, 'bulan' => $bulan])
            ->with('status', sprintf('Kolektibilitas %02d-%04d dihitung untuk %d kontrak.', $bulan, $tahun, $hasil->count()));
    }

    public function tetapkan(TetapkanKolektibilitasRequest $request, Kolektibilitas $kolektibilitas, KolektibilitasService $service): RedirectResponse
    {
        $service->tetapkan(
            $kolektibilitas,
            StatusKolektibilitas::from($request->validated('status_kolek')),
            (string) $request->validated('alasan_penetapan'),
            $request->user(),
        );

        return back()->with('status', "Status kolektibilitas {$kolektibilitas->no_kontrak} ditetapkan.");
    }
}
