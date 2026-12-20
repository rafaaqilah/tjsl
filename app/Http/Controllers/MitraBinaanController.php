<?php

namespace App\Http\Controllers;

use App\Models\Kontrak;
use App\Support\Fungsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu Mitra Binaan: daftar mitra yang sudah diterima (sudah punya kontrak).
 * Satu baris = satu nomor kontrak (mitra tidak punya ID tersendiri).
 * Kontrak baru dibuat di menu Kontrak; di sini hanya lihat dan ubah identitas mitra.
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
            'status' => ['nullable', Rule::in(KontrakController::STATUS)],
        ]);

        $daftarMitra = Kontrak::query()
            ->cari($filter['cari'] ?? null)
            ->when($filter['provinsi'] ?? null, fn ($q, $v) => $q->where('provinsi', $v))
            ->when($filter['kabupaten'] ?? null, fn ($q, $v) => $q->where('kabupaten', $v))
            ->when($filter['sektor'] ?? null, fn ($q, $v) => $q->where('sektor', $v))
            ->when($filter['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->with('penyaluran')
            ->orderByDesc('tanggal_kontrak')->orderBy('no_kontrak')
            ->paginate(25)->withQueryString();

        // Jumlah per status (Aktif = masih mencicil, Lunas = sudah selesai) untuk tab
        $jumlahStatus = Kontrak::query()
            ->cari($filter['cari'] ?? null)
            ->when($filter['provinsi'] ?? null, fn ($q, $v) => $q->where('provinsi', $v))
            ->when($filter['kabupaten'] ?? null, fn ($q, $v) => $q->where('kabupaten', $v))
            ->when($filter['sektor'] ?? null, fn ($q, $v) => $q->where('sektor', $v))
            ->selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');

        return view('mitra-binaan', [
            'jumlahStatus' => $jumlahStatus,
            'daftarMitra' => $daftarMitra,
            'filter' => $filter,
            'ubah' => $request->filled('ubah') ? Kontrak::find($request->string('ubah')) : null,
        ]);
    }

    /** Kontrak baru sekarang dibuat di menu Kontrak (alur: Proposal → Survei → Kontrak). */
    public function tambah(Request $request): RedirectResponse
    {
        return redirect()->route('kontrak.tambah', array_filter(['proposal' => $request->integer('proposal') ?: null]));
    }

    /** Overview lengkap data Mitra Binaan (bisa dicetak). */
    public function lihat(Kontrak $kontrak): View
    {
        $kontrak->load(['proposal', 'penyaluran', 'jaminan', 'pengguna']);
        $hariIni = now()->toDateString();
        $posisi = Fungsi::posisi($kontrak, $hariIni);

        return view('mitra-lihat', [
            'm' => $kontrak,
            'posisi' => $posisi,
            'jatuhTempo' => Fungsi::jatuhTempoAkhir($kontrak),
            'realisasi' => Fungsi::tanggalRealisasi($kontrak),
            'bermasalah' => Fungsi::tanggalBermasalah($posisi, $hariIni),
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
        $data = $request->validate(self::aturanIdentitas($request), [
            'kabupaten.in' => 'Kabupaten/kota tidak sesuai provinsi yang dipilih.',
        ]);

        DB::transaction(function () use ($kontrak, $data) {
            $kontrak->update($data);
            Fungsi::samakanDariKontrak($kontrak->fresh());
        });

        return redirect()->route('mitra.lihat', $kontrak)->with('sukses', "Data Mitra Binaan {$kontrak->no_kontrak} diperbarui.");
    }

    /** @return array<string, mixed> */
    public static function aturanIdentitas(Request $request): array
    {
        $wilayah = config('tjsl.wilayah');

        return [
            'nama_mitra' => ['required', 'string', 'max:100'],
            'nama_usaha' => ['nullable', 'string', 'max:150'],
            'no_ktp' => ['nullable', 'digits_between:8,20'],
            'no_telp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'alamat_usaha' => ['nullable', 'string', 'max:255'],
            'mulai_usaha' => ['nullable', 'date', 'before_or_equal:today'],
            'provinsi' => ['required', Rule::in(array_keys($wilayah))],
            'kabupaten' => ['required', Rule::in($wilayah[$request->input('provinsi')] ?? [])],
            'sektor' => ['required', Rule::in(config('tjsl.sektor'))],
        ];
    }
}
