<?php

namespace App\Http\Controllers;

use App\Models\Kontrak;
use App\Models\Proposal;
use App\Support\Fungsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu Mitra Binaan: daftar dan entry data Mitra Binaan.
 * Satu baris = satu nomor kontrak (mitra tidak punya ID tersendiri).
 */
class MitraBinaanController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:40'],
            'kabupaten' => ['nullable', 'string', 'max:60'],
            'sektor' => ['nullable', 'string', 'max:30'],
        ]);

        $daftarMitra = Kontrak::query()
            ->cari($filter['cari'] ?? null)
            ->when($filter['provinsi'] ?? null, fn ($q, $v) => $q->where('provinsi', $v))
            ->when($filter['kabupaten'] ?? null, fn ($q, $v) => $q->where('kabupaten', $v))
            ->when($filter['sektor'] ?? null, fn ($q, $v) => $q->where('sektor', $v))
            ->orderByDesc('tanggal_kontrak')->orderBy('no_kontrak')
            ->paginate(25)->withQueryString();

        $proposalLayak = Proposal::query()->where('status', 'Layak')->doesntHave('kontrak')->orderBy('tanggal')->get();
        $dariProposal = $request->integer('proposal') ? $proposalLayak->firstWhere('id', $request->integer('proposal')) : null;

        return view('mitra-binaan', [
            'daftarMitra' => $daftarMitra,
            'filter' => $filter,
            'proposalLayak' => $proposalLayak,
            'dariProposal' => $dariProposal,
            'ubah' => $request->filled('ubah') ? Kontrak::find($request->string('ubah')) : null,
        ]);
    }

    /** Halaman form input (masih di menu yang sama). */
    public function tambah(Request $request): View
    {
        return $this->index($request)->with('halaman', 'form');
    }

    /** Halaman form ubah (masih di menu yang sama). */
    public function ubahForm(Request $request, Kontrak $kontrak): View
    {
        $request->merge(['ubah' => $kontrak->no_kontrak]);

        return $this->index($request)->with('halaman', 'form');
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate(array_merge($this->aturanIdentitas($request), [
            'no_kontrak' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-\/]+$/', 'unique:kontrak,no_kontrak'],
            'id_proposal' => ['nullable', 'integer', Rule::exists('proposal', 'id')->where('status', 'Layak')],
            'tanggal_kontrak' => ['required', 'date'],
            'mulai_cicil' => ['required', 'date', 'after_or_equal:tanggal_kontrak'],
            'lama_bulan' => ['required', 'integer', 'min:1', 'max:120'],
            'pinjaman' => ['required', 'string', 'max:30'],
            'persen_jasa' => ['required', 'numeric', 'min:0', 'max:100'],
            'no_briva' => ['nullable', 'string', 'max:30'],
        ]), [
            'no_kontrak.unique' => 'Nomor kontrak sudah dipakai.',
            'no_kontrak.regex' => 'Nomor kontrak hanya boleh huruf, angka, tanda - atau /.',
            'kabupaten.in' => 'Kabupaten/kota tidak sesuai provinsi yang dipilih.',
        ]);

        $pinjaman = Fungsi::sen($data['pinjaman']);
        if ($pinjaman <= 0) {
            return back()->withInput()->withErrors(['pinjaman' => 'Nilai pinjaman harus lebih dari nol.']);
        }
        $jasa = Fungsi::hitungJasa($pinjaman, (float) $data['persen_jasa'], (int) $data['lama_bulan']);

        DB::transaction(function () use ($data, $pinjaman, $jasa) {
            Kontrak::create(array_merge($data, [
                'pinjaman' => Fungsi::desimal($pinjaman),
                'jasa' => Fungsi::desimal($jasa),
                'angsuran_bulanan' => Fungsi::desimal(Fungsi::angsuranBulanan($pinjaman, $jasa, (int) $data['lama_bulan'])),
                'status' => 'Aktif',
            ]));

            if (! empty($data['id_proposal'])) {
                Proposal::query()->whereKey($data['id_proposal'])->update(['status' => 'Dikontrakkan']);
            }
        });

        return redirect()->route('mitra')->with('sukses', "Mitra Binaan {$data['nama_mitra']} dengan kontrak {$data['no_kontrak']} tersimpan. Jasa ".Fungsi::rupiah($jasa).'.');
    }

    public function ubah(Request $request, Kontrak $kontrak): RedirectResponse
    {
        $data = $request->validate($this->aturanIdentitas($request), [
            'kabupaten.in' => 'Kabupaten/kota tidak sesuai provinsi yang dipilih.',
        ]);

        $kontrak->update($data);

        return redirect()->route('mitra')->with('sukses', "Data Mitra Binaan {$kontrak->no_kontrak} diperbarui.");
    }

    /** @return array<string, mixed> */
    private function aturanIdentitas(Request $request): array
    {
        $wilayah = config('tjsl.wilayah');

        return [
            'nama_mitra' => ['required', 'string', 'max:100'],
            'nama_usaha' => ['nullable', 'string', 'max:150'],
            'no_ktp' => ['nullable', 'digits_between:8,20'],
            'no_telp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'provinsi' => ['required', Rule::in(array_keys($wilayah))],
            'kabupaten' => ['required', Rule::in($wilayah[$request->input('provinsi')] ?? [])],
            'sektor' => ['required', Rule::in(config('tjsl.sektor'))],
        ];
    }
}
