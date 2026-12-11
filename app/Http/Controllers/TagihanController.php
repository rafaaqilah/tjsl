<?php

namespace App\Http\Controllers;

use App\Models\Kontrak;
use App\Models\Penagihan;
use App\Support\Fungsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu Tunggakan & Surat Tagih: daftar Mitra Binaan yang menunggak, monitoring penagihan
 * (kapan terakhir di-WhatsApp/telepon/dikunjungi), penerbitan surat tagih, dan cetak surat.
 */
class TagihanController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', Rule::in(array_keys(config('tjsl.wilayah')))],
            'kabupaten' => ['nullable', 'string', 'max:60'],
            'kolektibilitas' => ['nullable', Rule::in(array_keys(config('tjsl.kolektibilitas')))],
            'tab' => ['nullable', Rule::in(['tunggakan', 'surat', 'riwayat'])],
        ]);
        $tanggal = now()->toDateString();

        $menunggak = Fungsi::daftarPosisi($tanggal, $filter)
            ->filter(fn ($b) => $b['posisi']['tunggakan'] > 0)
            ->sortByDesc(fn ($b) => $b['posisi']['telat'])->values();

        $terakhir = Penagihan::query()->whereIn('no_kontrak', $menunggak->pluck('kontrak.no_kontrak'))
            ->orderByDesc('tanggal')->orderByDesc('id')->get()->groupBy('no_kontrak');

        return view('tagihan', [
            'menunggak' => $menunggak,
            'terakhir' => $terakhir,
            'suratTerbit' => Penagihan::query()->where('cara', 'Surat')->with('kontrak')->orderByDesc('tanggal')->orderByDesc('id')->paginate(20, ['*'], 'hal_surat')->withQueryString(),
            'riwayat' => Penagihan::query()->with(['kontrak', 'pembuat'])->orderByDesc('tanggal')->orderByDesc('id')->paginate(25, ['*'], 'hal_riwayat')->withQueryString(),
            'filter' => $filter,
            'tab' => $filter['tab'] ?? 'tunggakan',
        ]);
    }

    /** Halaman form catat penagihan untuk satu kontrak. */
    public function formCatat(Kontrak $kontrak): View
    {
        return view('tagihan', [
            'formCatat' => true,
            'kontrak' => $kontrak,
            'posisi' => Fungsi::posisi($kontrak, now()->toDateString()),
            'riwayatKontrak' => Penagihan::query()->where('no_kontrak', $kontrak->no_kontrak)->orderByDesc('tanggal')->orderByDesc('id')->limit(10)->get(),
        ]);
    }

    /** Catat penagihan lewat WhatsApp, telepon, atau kunjungan. */
    public function catat(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'no_kontrak' => ['required', 'exists:kontrak,no_kontrak'],
            'cara' => ['required', Rule::in(['WhatsApp', 'Telepon', 'Kunjungan'])],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'hasil' => ['nullable', 'string', 'max:255'],
            'janji_bayar' => ['nullable', 'date', 'after_or_equal:tanggal'],
        ]);

        $kontrak = Kontrak::findOrFail($data['no_kontrak']);
        $posisi = Fungsi::posisi($kontrak, $data['tanggal']);
        Penagihan::create($data + [
            'tunggakan' => Fungsi::desimal($posisi['tunggakan']),
            'telat' => $posisi['telat'],
            'kolektibilitas' => $posisi['kolektibilitas'],
            'dibuat_oleh' => $request->user()->id,
        ]);

        return redirect()->route('tagihan')->with('sukses', "Penagihan {$data['cara']} ke {$kontrak->nama_mitra} ({$kontrak->no_kontrak}) tercatat.");
    }

    /** Terbitkan surat tagih bernomor untuk satu kontrak. */
    public function terbitkan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'no_kontrak' => ['required', 'exists:kontrak,no_kontrak'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
        ]);
        $kontrak = Kontrak::findOrFail($data['no_kontrak']);
        $posisi = Fungsi::posisi($kontrak, $data['tanggal']);
        if ($posisi['tunggakan'] <= 0) {
            return back()->with('galat', "Kontrak {$kontrak->no_kontrak} tidak punya tunggakan, surat tagih tidak perlu diterbitkan.");
        }

        $surat = DB::transaction(function () use ($data, $kontrak, $posisi, $request) {
            $awalan = 'ST-'.Carbon::parse($data['tanggal'])->format('Y/m').'/';
            $terakhir = Penagihan::query()->where('nomor_surat', 'like', $awalan.'%')->lockForUpdate()->max('nomor_surat');
            $urut = $terakhir ? (int) substr($terakhir, -3) + 1 : 1;

            return Penagihan::create([
                'no_kontrak' => $kontrak->no_kontrak,
                'tanggal' => $data['tanggal'],
                'cara' => 'Surat',
                'nomor_surat' => $awalan.str_pad((string) $urut, 3, '0', STR_PAD_LEFT),
                'surat_ke' => Penagihan::query()->where('no_kontrak', $kontrak->no_kontrak)->where('cara', 'Surat')->count() + 1,
                'tunggakan' => Fungsi::desimal($posisi['tunggakan']),
                'telat' => $posisi['telat'],
                'kolektibilitas' => $posisi['kolektibilitas'],
                'dibuat_oleh' => $request->user()->id,
            ]);
        });

        return redirect()->route('tagihan', ['tab' => 'surat'])->with('sukses', "Surat tagih {$surat->nomor_surat} untuk {$kontrak->nama_mitra} diterbitkan. Klik Cetak untuk mencetak.");
    }

    public function cetak(Penagihan $surat): View
    {
        abort_unless($surat->cara === 'Surat', 404);
        $kontrak = $surat->kontrak;

        return view('tagihan', [
            'cetak' => $surat,
            'kontrak' => $kontrak,
            'posisi' => Fungsi::posisi($kontrak, $surat->tanggal->toDateString()),
        ]);
    }
}
