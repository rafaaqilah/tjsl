<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun yang dinonaktifkan Admin langsung kehilangan sesi, meskipun sudah login sebelumnya
 * (PRD 3.2: akun dinonaktifkan, bukan dihapus).
 */
class PastikanAkunAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->aktif) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akun Anda tidak aktif.'], 403);
            }

            return redirect()->route('login')->with('error', 'Akun Anda tidak aktif. Hubungi Admin Unit TJSL.');
        }

        return $next($request);
    }
}
