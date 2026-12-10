<?php

namespace App\Http\Controllers;

use App\Models\KonfirmasiPembayaran;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Bukti pembayaran disimpan di luar folder publik dan hanya dikirim lewat controller ini
 * setelah KonfirmasiPembayaranPolicy::lihatBukti mengizinkan (keputusan tetap).
 */
class BuktiPembayaranController extends Controller
{
    public function show(KonfirmasiPembayaran $konfirmasi): StreamedResponse
    {
        Gate::authorize('lihatBukti', $konfirmasi);

        $disk = Storage::disk((string) config('tjsl.bukti_pembayaran.disk'));
        abort_unless($disk->exists($konfirmasi->bukti_transfer), 404, 'Berkas bukti tidak ditemukan.');

        $ekstensi = pathinfo($konfirmasi->bukti_transfer, PATHINFO_EXTENSION);

        return $disk->response(
            $konfirmasi->bukti_transfer,
            'bukti-konfirmasi-'.$konfirmasi->id_konfirmasi.'.'.$ekstensi,
            [
                'Content-Type' => $konfirmasi->bukti_mime,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
            'inline',
        );
    }
}
