<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Models\Survei;
use App\Support\Fungsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu Survei: entry hasil survei lapangan atas proposal.
 */
class SurveiController extends Controller
{
    public function index(Request $request): View
    {
        $tahun = $request->integer('tahun') ?: null;

        return view('survei', [
            'daftarSurvei' => Survei::query()->with('proposal')
                ->when($tahun, fn ($q) => $q->whereYear('tanggal', $tahun))
                ->orderByDesc('tanggal')->orderByDesc('id')
                ->paginate(25)->withQueryString(),
            'proposalMenunggu' => Proposal::query()->whereIn('status', ['Diajukan', 'Disurvei'])->orderBy('tanggal')->get(),
            'pilihProposal' => $request->integer('proposal') ?: null,
            'tahun' => $tahun,
        ]);
    }

    /** Halaman form input (masih di menu yang sama). */
    public function tambah(Request $request): View
    {
        return $this->index($request)->with('halaman', 'form');
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_proposal' => ['required', Rule::exists('proposal', 'id')->whereIn('status', ['Diajukan', 'Disurvei'])],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'petugas' => ['required', 'string', 'max:100'],
            'omzet_bulanan' => ['nullable', 'string', 'max:30'],
            'rekomendasi' => ['required', Rule::in(['Layak', 'Tidak Layak'])],
            'nilai_rekomendasi' => ['nullable', 'string', 'max:30'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], ['id_proposal.exists' => 'Proposal tidak ditemukan atau sudah dinilai.']);

        $proposal = DB::transaction(function () use ($data) {
            Survei::create(array_merge($data, [
                'omzet_bulanan' => $data['omzet_bulanan'] ? Fungsi::desimal(Fungsi::sen($data['omzet_bulanan'])) : null,
                'nilai_rekomendasi' => $data['nilai_rekomendasi'] ? Fungsi::desimal(Fungsi::sen($data['nilai_rekomendasi'])) : null,
            ]));
            $proposal = Proposal::query()->lockForUpdate()->findOrFail($data['id_proposal']);
            // Tanpa penilaian Manager: status proposal langsung mengikuti rekomendasi survei
            $proposal->update(['status' => $data['rekomendasi']]);

            return $proposal;
        });

        return redirect()->route('survei')->with('sukses', "Hasil survei proposal {$proposal->nomor} tersimpan. Status proposal: {$proposal->status}.");
    }
}
