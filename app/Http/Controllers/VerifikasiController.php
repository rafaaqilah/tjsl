<?php

namespace App\Http\Controllers;

use App\Models\Konfirmasi;
use App\Support\Fungsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menu Verifikasi Konfirmasi: konfirmasi pembayaran dari Mitra Binaan diterima
 * (langsung menjadi jurnal angsuran) atau ditolak dengan alasan.
 */
class VerifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(['Menunggu', 'Diterima', 'Ditolak'])],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);
        $status = $data['status'] ?? 'Menunggu';
        $cari = trim((string) ($data['cari'] ?? ''));

        $daftarKonfirmasi = Konfirmasi::query()->with(['pengguna.kontrak', 'jurnal'])
            ->where('status', $status)
            ->when($cari !== '', fn ($q) => $q->whereHas('pengguna', fn ($p) => $p->where('no_kontrak', 'like', "%{$cari}%")
                ->orWhereHas('kontrak', fn ($k) => $k->cari($cari))))
            ->orderBy($status === 'Menunggu' ? 'created_at' : 'updated_at', $status === 'Menunggu' ? 'asc' : 'desc')
            ->paginate(25)->withQueryString();

        // Jumlah per status untuk label tab
        $jumlahStatus = Konfirmasi::query()->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');

        // Detail hanya dibuka setelah tombol Periksa/Lihat diklik
        $idLihat = $request->integer('lihat');
        $lihat = $idLihat ? Konfirmasi::with(['pengguna.kontrak', 'jurnal.detail', 'verifikator'])->find($idLihat) : null;

        return view('verifikasi', [
            'daftarKonfirmasi' => $daftarKonfirmasi,
            'status' => $status,
            'cari' => $cari,
            'jumlahStatus' => $jumlahStatus,
            'lihat' => $lihat,
            'posisi' => $lihat?->pengguna?->kontrak ? Fungsi::posisi($lihat->pengguna->kontrak, now()->toDateString()) : null,
            'rincian' => ($lihat && $lihat->status === 'Menunggu' && $lihat->pengguna?->kontrak)
                ? rescue(fn () => Fungsi::bagiCicilan($lihat->pengguna->kontrak, Fungsi::sen($lihat->jumlah), $lihat->tanggal_bayar->toDateString()), null, false)
                : null,
        ]);
    }

    public function terima(Request $request, Konfirmasi $konfirmasi): RedirectResponse
    {
        // Penerimaan cicilan selalu masuk ke rekening BRI perusahaan
        $data = ['rekening' => config('tjsl.bank_utama')];

        $jurnal = DB::transaction(function () use ($konfirmasi, $data, $request) {
            $konfirmasi = Konfirmasi::query()->lockForUpdate()->findOrFail($konfirmasi->id);
            if ($konfirmasi->status === 'Diterima' && $konfirmasi->jurnal) {
                return $konfirmasi->jurnal;
            }
            if ($konfirmasi->status !== 'Menunggu') {
                abort(409, 'Konfirmasi ini sudah diproses.');
            }

            $kontrak = $konfirmasi->pengguna->kontrak;
            $jurnal = Fungsi::catatCicilan(
                $kontrak,
                $konfirmasi->tanggal_bayar->toDateString(),
                Fungsi::sen($konfirmasi->jumlah),
                $data['rekening'],
                "Cicilan {$kontrak->no_kontrak} a.n. {$kontrak->nama_mitra} (konfirmasi #{$konfirmasi->id})",
                'konfirmasi:'.$konfirmasi->id,
                $request->user(),
            );

            $konfirmasi->update(['status' => 'Diterima', 'id_jurnal' => $jurnal->id, 'diverifikasi_oleh' => $request->user()->id]);

            return $jurnal;
        });

        return redirect()->route('verifikasi')->with('sukses', "Konfirmasi diterima dan dicatat sebagai jurnal {$jurnal->no_bukti}.");
    }

    public function tolak(Request $request, Konfirmasi $konfirmasi): RedirectResponse
    {
        $data = $request->validate(['alasan_tolak' => ['required', 'string', 'min:5', 'max:255']]);

        $berhasil = DB::transaction(function () use ($konfirmasi, $data, $request) {
            $konfirmasi = Konfirmasi::query()->lockForUpdate()->findOrFail($konfirmasi->id);
            if ($konfirmasi->status !== 'Menunggu') {
                return false;
            }
            $konfirmasi->update(['status' => 'Ditolak', 'alasan_tolak' => $data['alasan_tolak'], 'diverifikasi_oleh' => $request->user()->id]);

            return true;
        });

        return $berhasil
            ? redirect()->route('verifikasi')->with('sukses', 'Konfirmasi ditolak. Mitra dapat melihat alasannya di portal.')
            : back()->with('galat', 'Konfirmasi ini sudah diproses sebelumnya.');
    }

    public function bukti(Konfirmasi $konfirmasi): StreamedResponse
    {
        $disk = Storage::disk(config('tjsl.bukti.disk'));
        abort_unless($disk->exists($konfirmasi->file_bukti), 404, 'File bukti tidak ditemukan.');

        return $disk->response($konfirmasi->file_bukti, 'bukti-'.$konfirmasi->id.'.'.pathinfo($konfirmasi->file_bukti, PATHINFO_EXTENSION));
    }
}
