<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Menu Masuk: login dengan username, keluar, dan ganti kata sandi.
 */
class MasukController extends Controller
{
    public function beranda(Request $request): RedirectResponse
    {
        $pengguna = $request->user();
        if (! $pengguna) {
            return redirect()->route('login');
        }

        return $pengguna->adalahMitra() ? redirect()->route('portal.index') : redirect()->route('dashboard');
    }

    public function formMasuk(): View
    {
        return view('masuk', ['halaman' => 'masuk']);
    }

    public function masuk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ]);

        $kunci = Str::lower($data['username']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            throw ValidationException::withMessages([
                'username' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.',
            ]);
        }

        if (! Auth::attempt(['username' => $data['username'], 'password' => $data['password'], 'aktif' => true], $request->boolean('ingat'))) {
            RateLimiter::hit($kunci, 60);
            throw ValidationException::withMessages(['username' => 'Username atau kata sandi salah, atau akun nonaktif.']);
        }

        RateLimiter::clear($kunci);
        $request->session()->regenerate();

        return redirect()->route('beranda');
    }

    public function keluar(Request $request): RedirectResponse
    {
        $mitra = (bool) $request->user()?->adalahMitra();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Mitra Binaan kembali ke login Portal Mitra, pegawai ke login Unit TJSL
        return redirect()->route($mitra ? 'portal.login' : 'login');
    }

    /* ---------------------------------------------------------------
     |  Login Portal Mitra Binaan (/mitra/login)
     |  Memakai tabel users, tetapi hanya menerima peran Mitra Binaan.
     |  Username Mitra Binaan = nomor kontrak.
     * --------------------------------------------------------------- */

    public function formMasukMitra(): View
    {
        return view('mitra-masuk', ['halaman' => 'masuk']);
    }

    public function masukMitra(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'no_kontrak' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ], [
            'no_kontrak.required' => 'Nomor kontrak wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $kunci = 'mitra|'.Str::lower($data['no_kontrak']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            throw ValidationException::withMessages([
                'no_kontrak' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.',
            ]);
        }

        $pengguna = User::query()->where('username', trim($data['no_kontrak']))->first();
        if (! $pengguna || ! Hash::check($data['password'], $pengguna->password)) {
            RateLimiter::hit($kunci, 60);
            throw ValidationException::withMessages(['password' => 'Nomor kontrak atau kata sandi salah.']);
        }
        if (! $pengguna->adalahMitra()) {
            throw ValidationException::withMessages(['no_kontrak' => 'Akun ini tidak terdaftar sebagai Mitra Binaan.']);
        }
        if (! $pengguna->aktif) {
            throw ValidationException::withMessages(['no_kontrak' => 'Akun Anda nonaktif. Hubungi Unit TJSL PT INTI.']);
        }

        RateLimiter::clear($kunci);
        Auth::login($pengguna);
        $request->session()->regenerate();

        return redirect()->route('portal.index');
    }

    /** Lupa kata sandi: tidak ada reset otomatis, mitra diarahkan menghubungi Unit TJSL. */
    public function lupaSandiMitra(): View
    {
        return view('mitra-masuk', ['halaman' => 'lupa']);
    }

    public function formGantiSandi(): View
    {
        return view('masuk', ['halaman' => 'ganti-sandi']);
    }

    public function gantiSandi(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password_lama' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:password_lama', Password::min(8)->letters()->numbers()],
        ], [
            'password_lama.current_password' => 'Kata sandi lama salah.',
            'password.different' => 'Kata sandi baru harus berbeda dari yang lama.',
        ]);

        $request->user()->update([
            'password' => Hash::make($data['password']),
            'harus_ganti_password' => false,
            'sandi_sementara' => null, // sandi sementara tidak berlaku lagi
        ]);

        return redirect()->route('beranda')->with('sukses', 'Kata sandi berhasil diganti.');
    }
}
