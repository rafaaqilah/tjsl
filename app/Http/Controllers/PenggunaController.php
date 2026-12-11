<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu Kelola Pengguna (Admin): akun Tim TJSL dan Mitra Binaan.
 */
class PenggunaController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'peran' => ['nullable', Rule::in(User::SEMUA_PERAN)],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        return view('pengguna', [
            'daftarPengguna' => User::query()
                ->when($filter['peran'] ?? null, fn ($q, $v) => $q->where('peran', $v))
                ->when($filter['cari'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$v}%")->orWhere('username', 'like', "%{$v}%")))
                ->orderBy('peran')->orderBy('username')
                ->paginate(30)->withQueryString(),
            'filter' => $filter,
        ]);
    }

    /** Halaman form input (masih di menu yang sama). */
    public function tambah(Request $request): View
    {
        return $this->index($request)->with('halaman', 'form');
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._\-]+$/', 'unique:users,username'],
            'peran' => ['required', Rule::in([User::OPERASIONAL, User::AKUNTANSI, User::MANAGER, User::ADMIN])],
        ]);

        $sandiSementara = Str::password(10, symbols: false);
        User::create($data + ['password' => Hash::make($sandiSementara), 'aktif' => true, 'harus_ganti_password' => true]);

        return back()->with('sukses', "Pengguna {$data['username']} dibuat. Kata sandi sementara: {$sandiSementara} (hanya tampil sekali).");
    }

    public function ubahStatus(Request $request, User $pengguna): RedirectResponse
    {
        if ($pengguna->is($request->user())) {
            return back()->with('galat', 'Anda tidak bisa menonaktifkan akun sendiri.');
        }
        $pengguna->update(['aktif' => ! $pengguna->aktif]);

        return back()->with('sukses', "Akun {$pengguna->username} ".($pengguna->aktif ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    public function resetSandi(User $pengguna): RedirectResponse
    {
        $sandiSementara = Str::password(10, symbols: false);
        $pengguna->update(['password' => Hash::make($sandiSementara), 'harus_ganti_password' => true]);

        return back()->with('sukses', "Kata sandi {$pengguna->username} direset. Sandi sementara: {$sandiSementara} (hanya tampil sekali).");
    }
}
