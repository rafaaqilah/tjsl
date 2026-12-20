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
        $filter = $request->validate([
            'tab' => ['nullable', Rule::in(['survei', 'keputusan', 'riwayat'])],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'cari' => ['nullable', 'string', 'max:100'],
            'buka' => ['nullable', 'integer'],
        ]);
        $tab = $filter['tab'] ?? 'survei';
        $tahun = $filter['tahun'] ?? null;
        $cari = $filter['cari'] ?? null;
        $menunggu = ProposalController::KELOMPOK['menunggu']['status'];

        $proposalDasar = fn () => Proposal::query()->whereIn('status', $menunggu)
            ->when($cari, fn ($q, $v) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$v}%")->orWhere('nomor', 'like', "%{$v}%")));

        // Tab 1: proposal yang belum disurvei
        $perluSurvei = $proposalDasar()->doesntHave('survei')->orderBy('tanggal')->orderBy('id')->get();
        // Tab 2: sudah disurvei, menunggu keputusan Manager
        $menungguKeputusan = $proposalDasar()->has('survei')
            ->with(['survei' => fn ($q) => $q->orderByDesc('tanggal')->orderByDesc('id')])
            ->orderBy('tanggal')->orderBy('id')->get();
        // Tab 3: riwayat survei
        $daftarSurvei = Survei::query()->with('proposal')
            ->when($tahun, fn ($q) => $q->whereYear('tanggal', $tahun))
            ->when($cari, fn ($q, $v) => $q->whereHas('proposal', fn ($p) => $p->where('nama', 'like', "%{$v}%")->orWhere('nomor', 'like', "%{$v}%")))
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->paginate(25)->withQueryString();

        return view('survei', [
            'tab' => $tab,
            'perluSurvei' => $perluSurvei,
            'menungguKeputusan' => $menungguKeputusan,
            'daftarSurvei' => $daftarSurvei,
            // Pilihan proposal di form survei: yang belum diputuskan
            'proposalMenunggu' => Proposal::query()->whereIn('status', ['Diajukan', 'Disurvei'])->orderBy('tanggal')->get(),
            'pilihProposal' => $request->integer('proposal') ?: null,
            'tahun' => $tahun,
            'cari' => $cari,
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
            'petugas_2' => ['nullable', 'string', 'max:100', 'different:petugas'],
            'mulai_usaha' => ['nullable', 'date', 'before_or_equal:today'],
            'nilai_rekomendasi' => ['nullable', 'string', 'max:30'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], [
            'id_proposal.exists' => 'Proposal tidak ditemukan atau sudah diputuskan.',
            'petugas_2.different' => 'Nama petugas 2 tidak boleh sama dengan petugas 1.',
            'mulai_usaha.before_or_equal' => 'Tanggal mulai usaha tidak boleh melewati hari ini.',
        ]);

        // Urutan alur: survei tidak boleh dicatat sebelum tanggal proposal diterima
        $tanggalProposal = Proposal::query()->whereKey($data['id_proposal'])->value('tanggal');
        if ($tanggalProposal && \Illuminate\Support\Carbon::parse($data['tanggal'])->lt(\Illuminate\Support\Carbon::parse($tanggalProposal)->startOfDay())) {
            return back()->withInput()->withErrors(['tanggal' => 'Tanggal survei tidak boleh sebelum tanggal proposal ('.Fungsi::tanggal($tanggalProposal).').']);
        }

        $proposal = DB::transaction(function () use ($data) {
            Survei::create(array_merge($data, [
                'nilai_rekomendasi' => $data['nilai_rekomendasi'] ? Fungsi::desimal(Fungsi::sen($data['nilai_rekomendasi'])) : null,
            ]));
            $proposal = Proposal::query()->lockForUpdate()->findOrFail($data['id_proposal']);
            // Setelah survei, proposal masuk tab "Menunggu keputusan" di menu Survei.
            $proposal->update(['status' => 'Disurvei']);

            return $proposal;
        });

        return redirect()->route('survei', ['tab' => 'keputusan'])->with('sukses', "Hasil survei proposal {$proposal->nomor} a.n. {$proposal->nama} berhasil disimpan.")
            ->with('langkah', [['Tinjau & putuskan', route('survei', ['tab' => 'keputusan', 'buka' => $proposal->id])]]);
    }
}
