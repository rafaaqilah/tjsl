<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu Daftar Akun (COA): daftar akun dan penambahan/perubahan akun oleh Staf Akuntansi.
 */
class AkunController extends Controller
{
    public function index(Request $request): View
    {
        return view('akun', [
            'daftarAkun' => Akun::query()->orderBy('kode')->get()->groupBy('golongan'),
            'ubah' => $request->filled('ubah') ? Akun::find($request->string('ubah')) : null,
            'dipakai' => array_values(config('tjsl.akun')),
        ]);
    }

    /** Halaman form input (masih di menu yang sama). */
    public function tambah(Request $request): View
    {
        return $this->index($request)->with('halaman', 'form');
    }

    /** Halaman form ubah (masih di menu yang sama). */
    public function ubahForm(Request $request, Akun $akun): View
    {
        $request->merge(['ubah' => $akun->kode]);

        return $this->index($request)->with('halaman', 'form');
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'regex:/^[0-9A-Za-z\-\.]+$/'],
            'nama' => ['required', 'string', 'max:150'],
            'golongan' => ['required', Rule::in(Akun::GOLONGAN)],
            'posisi' => ['required', Rule::in(['D', 'K'])],
            'aktif' => ['nullable', 'boolean'],
            'mode' => ['required', Rule::in(['tambah', 'ubah'])],
        ], ['kode.regex' => 'Kode akun hanya boleh angka, huruf, titik, dan tanda -.']);

        if ($data['mode'] === 'tambah' && Akun::query()->whereKey($data['kode'])->exists()) {
            return back()->withInput()->withErrors(['kode' => "Kode akun {$data['kode']} sudah ada. Pakai kode lain atau ubah akun tersebut dari daftar."]);
        }
        unset($data['mode']);
        // Penanda kas & setara kas (dipakai Laporan Arus Kas) tidak diisi manual lagi:
        // akun lama tetap memakai nilai sebelumnya, akun baru otomatis bila namanya Kas/Bank di Aset Lancar.
        $lama = Akun::find($data['kode']);
        $data['kas'] = $lama ? (bool) $lama->kas
            : ($data['golongan'] === 'Aset Lancar' && preg_match('/^(kas|bank)\b/i', $data['nama']) === 1);
        $data['aktif'] = $request->boolean('aktif');

        if (! $data['aktif'] && in_array($data['kode'], config('tjsl.akun'), true)) {
            return back()->withInput()->with('galat', "Akun {$data['kode']} dipakai jurnal otomatis dan tidak boleh dinonaktifkan.");
        }

        Akun::updateOrCreate(['kode' => $data['kode']], $data);

        return redirect()->route('akun')->with('sukses', "Akun {$data['kode']} · {$data['nama']} tersimpan.");
    }
}
