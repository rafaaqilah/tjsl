<?php

namespace App\Http\Controllers\Tjsl;

use App\Domain\Uang;
use App\Enums\StatusVerifikasi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tjsl\TerimaKonfirmasiRequest;
use App\Http\Requests\Tjsl\TolakKonfirmasiRequest;
use App\Models\KonfirmasiPembayaran;
use App\Models\Notifikasi;
use App\Services\KartuPiutangService;
use App\Services\VerifikasiKonfirmasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Use case "Memverifikasi Konfirmasi Pembayaran" (nama menunggu keputusan; PRD aturan 5).
 */
class VerifikasiKonfirmasiController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::enum(StatusVerifikasi::class)],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        $status = StatusVerifikasi::tryFrom($data['status'] ?? '') ?? StatusVerifikasi::MenungguVerifikasi;
        $cari = $data['cari'] ?? null;

        $konfirmasi = KonfirmasiPembayaran::query()
            ->status($status)
            ->with(['mitra:id_mitra,nama_pemilik,nama_perusahaan', 'verifikator:id_user,nama'])
            ->when($cari, fn ($q) => $q->whereHas('mitra', fn ($m) => $m->cari($cari)))
            ->orderBy($status === StatusVerifikasi::MenungguVerifikasi ? 'created_at' : 'diverifikasi_pada', $status === StatusVerifikasi::MenungguVerifikasi ? 'asc' : 'desc')
            ->paginate(15)
            ->withQueryString();

        $jumlahPerStatus = [];
        foreach (StatusVerifikasi::cases() as $s) {
            $jumlahPerStatus[$s->value] = KonfirmasiPembayaran::query()->status($s)->count();
        }

        return view('tjsl.verifikasi.index', [
            'konfirmasi' => $konfirmasi,
            'statusAktif' => $status,
            'jumlahPerStatus' => $jumlahPerStatus,
            'cari' => $cari,
        ]);
    }

    public function show(Request $request, KonfirmasiPembayaran $konfirmasi, KartuPiutangService $kartuPiutang): View
    {
        $konfirmasi->load(['mitra', 'pengirim:id_user,nama,username', 'verifikator:id_user,nama', 'angsuran.alokasi']);

        $kontrakPilihan = $konfirmasi->mitra->kontrak()
            ->orderByRaw("CASE WHEN status_kontrak = 'Aktif' THEN 0 ELSE 1 END")
            ->orderByDesc('tanggal_realisasi')
            ->get();

        $kontrakUtama = $kontrakPilihan->first();

        $kembar = KonfirmasiPembayaran::query()
            ->milikMitra($konfirmasi->id_mitra)
            ->whereKeyNot($konfirmasi->getKey())
            ->whereDate('tanggal', $konfirmasi->tanggal->toDateString())
            ->where('jumlah', $konfirmasi->jumlah)
            ->get(['id_konfirmasi', 'status_verifikasi', 'created_at']);

        Notifikasi::query()
            ->untuk($request->user()->id_user)
            ->where('tipe', Notifikasi::TIPE_KONFIRMASI_BARU)
            ->where('referensi_id', (string) $konfirmasi->getKey())
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);

        return view('tjsl.verifikasi.show', [
            'konfirmasi' => $konfirmasi,
            'kontrakPilihan' => $kontrakPilihan,
            'kartu' => $kontrakUtama === null ? null : $kartuPiutang->kartu($kontrakUtama),
            'konfirmasiKembar' => $kembar,
            'bolehVerifikasi' => $konfirmasi->masihMenunggu() && $request->user()->can('verifikasi', $konfirmasi),
        ]);
    }

    public function terima(TerimaKonfirmasiRequest $request, KonfirmasiPembayaran $konfirmasi, VerifikasiKonfirmasiService $service): RedirectResponse
    {
        $angsuran = $service->terima($konfirmasi->id_konfirmasi, $request->validated(), $request->user());

        return redirect()->route('tjsl.verifikasi.index')->with('status', sprintf(
            'Konfirmasi #%d diterima. Angsuran %s dicatat ke kontrak %s (jasa %s, pokok %s, lebih bayar %s), bukti jurnal %s.',
            $konfirmasi->id_konfirmasi,
            Uang::format($angsuran->jumlah),
            $angsuran->no_kontrak,
            Uang::format($angsuran->jasa),
            Uang::format($angsuran->pokok),
            Uang::format($angsuran->lebih_bayar),
            $angsuran->no_bukti,
        ));
    }

    public function tolak(TolakKonfirmasiRequest $request, KonfirmasiPembayaran $konfirmasi, VerifikasiKonfirmasiService $service): RedirectResponse
    {
        $service->tolak($konfirmasi->id_konfirmasi, $request->validated('alasan_penolakan'), $request->user());

        return redirect()->route('tjsl.verifikasi.index')
            ->with('status', "Konfirmasi #{$konfirmasi->id_konfirmasi} ditolak. Mitra dapat melihat alasannya di portal.");
    }
}
