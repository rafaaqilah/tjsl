<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun baru dan akun yang sandinya direset wajib mengganti kata sandi sebelum memakai
 * aplikasi (PRD Temuan 9: username mitra = kode kontrak mudah ditebak).
 */
class WajibGantiPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->harus_ganti_password) {
            return $next($request);
        }

        if ($request->routeIs('password.edit', 'password.update', 'logout')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Anda wajib mengganti kata sandi terlebih dahulu.'], 403);
        }

        return redirect()->route('password.edit')
            ->with('peringatan', 'Demi keamanan, ganti kata sandi awal Anda sebelum melanjutkan.');
    }
}
