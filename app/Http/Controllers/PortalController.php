<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Satu aplikasi, dua portal: setelah login pengguna diarahkan sesuai role.
 */
class PortalController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->adalahMitra()) {
            return redirect()->route('mitra.beranda');
        }

        if ($user->adalahPetugasTjsl()) {
            return redirect()->route('tjsl.dashboard');
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('error', 'Akun Anda belum memiliki role. Hubungi Admin Unit TJSL.');
    }
}
