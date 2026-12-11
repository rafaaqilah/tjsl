<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Support\Fungsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu Proposal: entry proposal calon Mitra Binaan. Kelayakan mengikuti rekomendasi hasil survei.
 */
class ProposalController extends Controller
{
    public const STATUS = ['Diajukan', 'Disurvei', 'Layak', 'Tidak Layak', 'Dikontrakkan'];

    public function index(Request $request): View
    {
        $filter = $request->validate([
            'status' => ['nullable', Rule::in(self::STATUS)],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        $daftarProposal = Proposal::query()
            ->withCount('survei')
            ->when($filter['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filter['tahun'] ?? null, fn ($q, $v) => $q->whereYear('tanggal', $v))
            ->when($filter['cari'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$v}%")->orWhere('nomor', 'like', "%{$v}%")))
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->paginate(25)->withQueryString();

        return view('proposal', ['daftarProposal' => $daftarProposal, 'filter' => $filter]);
    }

    /** Halaman form input (masih di menu yang sama). */
    public function tambah(Request $request): View
    {
        return $this->index($request)->with('halaman', 'form');
    }

    public function simpan(Request $request): RedirectResponse
    {
        $wilayah = config('tjsl.wilayah');
        $data = $request->validate([
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'nama' => ['required', 'string', 'max:100'],
            'nama_usaha' => ['nullable', 'string', 'max:150'],
            'no_ktp' => ['nullable', 'digits_between:8,20'],
            'no_telp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'provinsi' => ['required', Rule::in(array_keys($wilayah))],
            'kabupaten' => ['required', Rule::in($wilayah[$request->input('provinsi')] ?? [])],
            'sektor' => ['required', Rule::in(config('tjsl.sektor'))],
            'jenis' => ['required', Rule::in(['Baru', 'Lanjutan'])],
            'nilai_pengajuan' => ['required', 'string', 'max:30'],
        ], ['kabupaten.in' => 'Kabupaten/kota tidak sesuai provinsi yang dipilih.']);

        $nilai = Fungsi::sen($data['nilai_pengajuan']);
        if ($nilai <= 0) {
            return back()->withInput()->withErrors(['nilai_pengajuan' => 'Nilai pengajuan harus lebih dari nol.']);
        }

        $proposal = DB::transaction(fn () => Proposal::create(array_merge($data, [
            'nomor' => Fungsi::nomorProposal($data['tanggal']),
            'nilai_pengajuan' => Fungsi::desimal($nilai),
            'status' => 'Diajukan',
        ])));

        return redirect()->route('proposal')->with('sukses', "Proposal {$proposal->nomor} a.n. {$proposal->nama} tersimpan.");
    }
}
