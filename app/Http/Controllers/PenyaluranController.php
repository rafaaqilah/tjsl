<?php

namespace App\Http\Controllers;

use App\Models\Kontrak;
use App\Models\Penyaluran;
use App\Support\Fungsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu Transaksi · Penyaluran Dana: dicatat setelah dana benar-benar ditransfer ke Mitra Binaan
 * melalui BRI (rekening sumber dan bank tujuan selalu BRI). Setiap data yang disimpan langsung
 * dibuatkan jurnal penyaluran. Status "disalurkan" tampil otomatis di menu Kontrak.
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
        // Rekening sumber dan bank tujuan selalu BRI
        $request->merge(['rekening_sumber' => config('tjsl.bank_utama'), 'bank_tujuan' => 'BRI']);

        $data = $request->validate([
            'no_kontrak' => ['required', 'exists:kontrak,no_kontrak', 'unique:penyaluran,no_kontrak'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'rekening_sumber' => ['required', Rule::in(array_keys(config('tjsl.rekening_penerimaan')))],
            'bank_tujuan' => ['required', 'string', 'max:30'],
            'no_rekening_tujuan' => ['nullable', 'string', 'max:30'],
            'atas_nama' => ['nullable', 'string', 'max:100'],
            'no_referensi' => ['nullable', 'string', 'max:60'],
            'bukti' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:2048'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'no_kontrak.unique' => 'Kontrak ini sudah tercatat disalurkan.',
            'bukti.mimes' => 'Bukti transfer harus berupa gambar PNG atau JPG.',
            'bukti.max' => 'Ukuran bukti transfer maksimal 2 MB.',
        ]);

        // Urutan alur: penyaluran tidak boleh sebelum tanggal kontrak
        $tanggalKontrak = Kontrak::query()->whereKey($data['no_kontrak'])->value('tanggal_kontrak');
        if ($tanggalKontrak && Carbon::parse($data['tanggal'])->lt(Carbon::parse($tanggalKontrak)->startOfDay())) {
            return back()->withInput()->withErrors(['tanggal' => 'Tanggal penyaluran tidak boleh sebelum tanggal kontrak ('.Fungsi::tanggal($tanggalKontrak).').']);
        }

        unset($data['bukti']);
        if ($request->hasFile('bukti')) {
            $data['file_bukti'] = $request->file('bukti')->store('penyaluran', config('tjsl.bukti.disk'));
        }

        $kontrak = Kontrak::findOrFail($data['no_kontrak']);
        $penyaluran = Fungsi::salurkan($kontrak, $data, $request->user());

        return redirect()->route('penyaluran')->with('sukses', "Penyaluran {$kontrak->no_kontrak} a.n. {$kontrak->nama_mitra} sebesar "
            .Fungsi::rupiah($penyaluran->jumlah)." berhasil dicatat.");
    }

    /** Tampilkan bukti transfer penyaluran (disimpan privat, hanya untuk petugas). */
    /** Detail satu penyaluran: data transfer, bukti, jurnal, dan kontrak. */
    public function lihat(Penyaluran $penyaluran): View
    {
        $penyaluran->load(['kontrak', 'rekening', 'pencatat', 'jurnal.detail.akun']);

        return view('penyaluran-lihat', ['d' => $penyaluran, 'k' => $penyaluran->kontrak]);
    }

    public function bukti(Penyaluran $penyaluran): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $disk = Storage::disk(config('tjsl.bukti.disk'));
        abort_unless($penyaluran->file_bukti && $disk->exists($penyaluran->file_bukti), 404, 'File bukti tidak ditemukan.');

        return $disk->response($penyaluran->file_bukti, 'bukti-penyaluran-'.$penyaluran->no_kontrak.'.'.pathinfo($penyaluran->file_bukti, PATHINFO_EXTENSION));
    }
}
