<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Support\Fungsi;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menu Buku Besar: mutasi dan saldo berjalan satu akun pada rentang tanggal.
 */
class BukuBesarController extends Controller
{
    public function index(Request $request): View|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        $data = $request->validate([
            'akun' => ['nullable', 'exists:akun,kode'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);
        $dari = $data['dari'] ?? now()->startOfMonth()->toDateString();
        $sampai = $data['sampai'] ?? now()->endOfMonth()->toDateString();
        $akun = Akun::find($data['akun'] ?? config('tjsl.akun.piutang')) ?? Akun::query()->orderBy('kode')->first();

        if ($akun && $request->query('unduh') === 'excel') {
            $buku = Fungsi::bukuBesar($akun, $dari, $sampai);

            return Fungsi::excel("Buku Besar {$akun->kode} {$dari} sd {$sampai}", [[
                'nama' => 'Buku Besar', 'judul' => ['BUKU BESAR', "{$akun->kode} · {$akun->nama}", Fungsi::tanggal($dari, 'd F Y').' s.d. '.Fungsi::tanggal($sampai, 'd F Y')],
                'kolom' => ['Tanggal', 'No bukti', 'Jenis', 'NK', 'Keterangan', 'Debet', 'Kredit', 'Saldo'],
                'baris' => [
                    ['sel' => ['Saldo awal', '', '', '', '', null, null, Fungsi::rp($buku['saldo_awal'])], 'gaya' => 'jumlah'],
                    ...array_map(fn ($b) => [\Illuminate\Support\Carbon::parse($b['tanggal'])->format('d/m/Y'), $b['no_bukti'], $b['jenis'], (string) $b['no_kontrak'], $b['keterangan'],
                        Fungsi::rp($b['debet_sen']), Fungsi::rp($b['kredit_sen']), Fungsi::rp($b['saldo'])], $buku['baris']),
                    ['sel' => ['Jumlah / saldo akhir', '', '', '', '', Fungsi::rp($buku['total_debet']), Fungsi::rp($buku['total_kredit']), Fungsi::rp($buku['saldo_akhir'])], 'gaya' => 'total'],
                ],
            ]]);
        }

        return view('buku-besar', [
            'akun' => $akun,
            'buku' => $akun ? Fungsi::bukuBesar($akun, $dari, $sampai) : null,
            'dari' => $dari,
            'sampai' => $sampai,
            'pilihanAkun' => Fungsi::pilihanAkun(),
        ]);
    }
}
