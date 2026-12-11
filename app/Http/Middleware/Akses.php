<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pemeriksaan akses dalam satu file: sudah login, akun aktif, sudah ganti kata sandi sementara,
 * dan peran sesuai. Contoh di route: ->middleware('akses:Staf Operasional,Manager').
 */
class Akses
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $pengguna = $request->user();

        if (! $pengguna) {
            return redirect()->route('login');
        }

        if (! $pengguna->aktif) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['username' => 'Akun Anda nonaktif. Hubungi Admin TJSL.']);
        }

        if ($pengguna->harus_ganti_password && ! $request->routeIs('ganti-sandi*', 'keluar')) {
            return redirect()->route('ganti-sandi')->with('peringatan', 'Silakan ganti kata sandi sementara terlebih dahulu.');
        }

        if ($peran !== [] && ! in_array($pengguna->peran, $peran, true)) {
            abort(403, 'Menu ini tidak tersedia untuk peran Anda.');
        }

        return $next($request);
    }
}
