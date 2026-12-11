<?php

namespace App\Http\Controllers;

use App\Models\Kontrak;
use App\Support\Fungsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu Kontrak: ketentuan pinjaman per nomor kontrak, status, dan akun login Mitra Binaan.
 */
class KontrakController extends Controller
{
    public const STATUS = ['Aktif', 'Lunas', 'Hapus Buku'];

    public function index(Request $request): View
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(self::STATUS)],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);

        $daftarKontrak = Kontrak::query()
            ->cari($filter['cari'] ?? null)
            ->when($filter['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filter['tahun'] ?? null, fn ($q, $v) => $q->whereYear('tanggal_kontrak', $v))
            ->withCount('jaminan')
            ->with('pengguna')
            ->orderByDesc('tanggal_kontrak')->orderBy('no_kontrak')
            ->paginate(25)->withQueryString();

        $mutasi = Fungsi::mutasiKontrak(now()->toDateString(), $daftarKontrak->pluck('no_kontrak')->all());

        return view('kontrak', [
            'daftarKontrak' => $daftarKontrak,
            'disalurkan' => collect($mutasi)->filter(fn ($m) => $m['disalurkan'])->keys()->all(),
            'filter' => $filter,
            'ubah' => $request->filled('ubah') ? Kontrak::find($request->string('ubah')) : null,
        ]);
    }

    /** Halaman form ubah (masih di menu yang sama). */
    public function ubahForm(Request $request, Kontrak $kontrak): View
    {
        $request->merge(['ubah' => $kontrak->no_kontrak]);

        return $this->index($request)->with('halaman', 'form');
    }

    public function ubah(Request $request, Kontrak $kontrak): RedirectResponse
    {
        $sudahDisalurkan = Fungsi::posisi($kontrak, now()->toDateString())['disalurkan'];

        $data = $request->validate([
            'tanggal_kontrak' => ['required', 'date'],
            'mulai_cicil' => ['required', 'date', 'after_or_equal:tanggal_kontrak'],
            'lama_bulan' => ['required', 'integer', 'min:1', 'max:120'],
            'pinjaman' => ['required', 'string', 'max:30'],
            'persen_jasa' => ['required', 'numeric', 'min:0', 'max:100'],
            'jasa_dibayar_awal' => ['nullable', 'string', 'max:30'],
            'no_briva' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::in(self::STATUS)],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $pinjaman = Fungsi::sen($data['pinjaman']);
        $berubah = $pinjaman !== Fungsi::sen($kontrak->pinjaman)
            || (int) $data['lama_bulan'] !== $kontrak->lama_bulan
            || (float) $data['persen_jasa'] !== (float) $kontrak->persen_jasa;

        if ($sudahDisalurkan && $pinjaman !== Fungsi::sen($kontrak->pinjaman)) {
            return back()->withInput()->with('galat', 'Nilai pinjaman tidak bisa diubah karena dana sudah disalurkan. Koreksi lewat Entry Jurnal.');
        }

        $jasa = $berubah
            ? Fungsi::hitungJasa($pinjaman, (float) $data['persen_jasa'], (int) $data['lama_bulan'])
            : Fungsi::sen($kontrak->jasa);

        $kontrak->update(array_merge($data, [
            'pinjaman' => Fungsi::desimal($pinjaman),
            'jasa' => Fungsi::desimal($jasa),
            'angsuran_bulanan' => Fungsi::desimal(Fungsi::angsuranBulanan($pinjaman, $jasa, (int) $data['lama_bulan'])),
            'jasa_dibayar_awal' => Fungsi::desimal(Fungsi::sen($data['jasa_dibayar_awal'] ?? 0)),
        ]));

        return redirect()->route('kontrak')->with('sukses', "Kontrak {$kontrak->no_kontrak} diperbarui.");
    }
}
