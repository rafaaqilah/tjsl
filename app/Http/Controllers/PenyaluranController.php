<?php

namespace App\Http\Controllers;

use App\Models\Kontrak;
use App\Models\Penyaluran;
use App\Support\Fungsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu Penyaluran Dana (master data): mencatat data penyaluran pinjaman ke Mitra Binaan
 * melalui BRI. Setiap data yang disimpan langsung dibuatkan jurnal penyaluran.
 */
class PenyaluranController extends Controller
{
    public function index(Request $request): View|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        $filter = $request->validate([
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);
        $tahun = (int) ($filter['tahun'] ?? now()->year);

        if ($request->query('unduh') === 'excel') {
            $daftar = Penyaluran::query()->with(['kontrak', 'jurnal', 'rekening'])->whereYear('tanggal', $tahun)->orderBy('tanggal')->get();

            return Fungsi::excel('Penyaluran '.$tahun, [[
                'nama' => 'Penyaluran', 'judul' => ['DATA PENYALURAN PINJAMAN MITRA BINAAN', 'Tahun '.$tahun],
                'kolom' => ['Tanggal', 'NK', 'Nama', 'Sektor', 'Kabupaten/kota', 'Provinsi', 'Dari rekening', 'Bank tujuan', 'No rekening', 'Atas nama', 'Referensi', 'Jumlah', 'No jurnal'],
                'baris' => [
                    ...$daftar->map(fn ($d) => [$d->tanggal->format('d/m/Y'), $d->no_kontrak, $d->kontrak->nama_mitra, $d->kontrak->sektor, $d->kontrak->kabupaten, $d->kontrak->provinsi,
                        (string) $d->rekening?->nama, $d->bank_tujuan, (string) $d->no_rekening_tujuan, (string) $d->atas_nama, (string) $d->no_referensi, Fungsi::rp(Fungsi::sen($d->jumlah)), (string) $d->jurnal?->no_bukti])->all(),
                    ['sel' => ['Jumlah', $daftar->count().' mitra', '', '', '', '', '', '', '', '', '', Fungsi::rp($daftar->sum(fn ($d) => Fungsi::sen($d->jumlah))), ''], 'gaya' => 'total'],
                ],
            ]]);
        }

        return view('penyaluran', [
            'belumDisalurkan' => Kontrak::query()->where('status', 'Aktif')->doesntHave('penyaluran')->orderBy('tanggal_kontrak')->get(),
            'daftar' => Penyaluran::query()->with(['kontrak', 'jurnal', 'rekening', 'pencatat'])
                ->whereYear('tanggal', $tahun)
                ->when($filter['cari'] ?? null, fn ($q, $v) => $q->whereHas('kontrak', fn ($k) => $k->cari($v)))
                ->orderByDesc('tanggal')->orderByDesc('id')->get(),
            'tahun' => $tahun,
            'cari' => $filter['cari'] ?? null,
            'pilihKontrak' => $request->string('kontrak')->toString() ?: null,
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
            'no_kontrak' => ['required', 'exists:kontrak,no_kontrak', 'unique:penyaluran,no_kontrak'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'rekening_sumber' => ['required', Rule::in(array_keys(config('tjsl.rekening_penerimaan')))],
            'bank_tujuan' => ['required', 'string', 'max:30'],
            'no_rekening_tujuan' => ['nullable', 'string', 'max:30'],
            'atas_nama' => ['nullable', 'string', 'max:100'],
            'no_referensi' => ['nullable', 'string', 'max:60'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], ['no_kontrak.unique' => 'Kontrak ini sudah tercatat disalurkan.']);

        $kontrak = Kontrak::findOrFail($data['no_kontrak']);
        $penyaluran = Fungsi::salurkan($kontrak, $data, $request->user());

        return redirect()->route('penyaluran')->with('sukses', "Penyaluran {$kontrak->no_kontrak} a.n. {$kontrak->nama_mitra} sebesar "
            .Fungsi::rupiah($penyaluran->jumlah)." tersimpan dan otomatis dijurnal ({$penyaluran->jurnal->no_bukti}).");
    }
}
