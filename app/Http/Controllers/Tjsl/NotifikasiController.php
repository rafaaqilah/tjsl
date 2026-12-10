<?php

namespace App\Http\Controllers\Tjsl;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Endpoint polling notifikasi (keputusan tetap: badge + polling AJAX, tanpa WebSocket).
 * Dipakai komponen Livewire NotifikasiBadge (wire:poll) maupun fetch() biasa.
 */
class NotifikasiController extends Controller
{
    /**
     * GET /tjsl/notifikasi/ringkas?setelah={id_notifikasi_terakhir}
     * jumlah     : badge (belum dibaca)
     * baru       : notifikasi belum dibaca dengan id > setelah, untuk pop-up
     * id_terakhir: simpan di klien untuk polling berikutnya
     */
    public function ringkas(Request $request): JsonResponse
    {
        $data = $request->validate([
            'setelah' => ['nullable', 'integer', 'min:0'],
        ]);

        $idUser = $request->user()->id_user;
        $setelah = (int) ($data['setelah'] ?? 0);

        $belumDibaca = Notifikasi::query()->untuk($idUser)->belumDibaca();

        $baru = (clone $belumDibaca)
            ->setelah($setelah)
            ->orderByDesc('id_notifikasi')
            ->limit(5)
            ->get(['id_notifikasi', 'tipe', 'judul', 'pesan', 'url', 'created_at']);

        return response()->json([
            'jumlah' => (clone $belumDibaca)->count(),
            'id_terakhir' => (int) Notifikasi::query()->untuk($idUser)->max('id_notifikasi'),
            'interval_detik' => (int) config('tjsl.notifikasi.interval_polling_detik'),
            'baru' => $baru->map(fn (Notifikasi $n) => [
                'id' => $n->id_notifikasi,
                'tipe' => $n->tipe,
                'judul' => $n->judul,
                'pesan' => $n->pesan,
                'url' => $n->url,
                'waktu' => $n->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function baca(Request $request, Notifikasi $notifikasi): JsonResponse|RedirectResponse
    {
        abort_unless($notifikasi->id_user === $request->user()->id_user, 403);

        $notifikasi->tandaiDibaca();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect($notifikasi->url ?? route('tjsl.dashboard'));
    }

    public function bacaSemua(Request $request): JsonResponse|RedirectResponse
    {
        $jumlah = Notifikasi::query()
            ->untuk($request->user()->id_user)
            ->belumDibaca()
            ->update(['dibaca_pada' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'ditandai' => $jumlah]);
        }

        return back()->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
