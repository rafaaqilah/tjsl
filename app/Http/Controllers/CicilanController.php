<?php

namespace App\Http\Controllers;

use App\Models\Jurnal;
use App\Models\Kontrak;
use App\Support\Fungsi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu Entry Cicilan: setiap cicilan langsung menjadi jurnal angsuran,
 * sehingga kartu piutang, dashboard, dan laporan langsung terbarui.
 */
class CicilanController extends Controller
{
    public function index(Request $request): View|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);
        $dari = $data['dari'] ?? now()->startOfMonth()->toDateString();
        $sampai = $data['sampai'] ?? now()->toDateString();

        $akun = config('tjsl.akun');
        $daftarCicilan = Jurnal::query()
            ->where('jenis', 'Angsuran')
            ->whereBetween('tanggal', [$dari, $sampai])
            ->when($data['cari'] ?? null, fn ($q, $v) => $q->whereHas('kontrak', fn ($k) => $k->cari($v)))
            ->with(['detail', 'kontrak', 'pembuat'])
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->get()
            ->map(fn (Jurnal $j) => [
                'jurnal' => $j,
                'jumlah' => $j->detail->sum(fn ($d) => Fungsi::sen($d->debet)),
                'pokok' => $j->detail->where('kode_akun', $akun['piutang'])->sum(fn ($d) => Fungsi::sen($d->kredit)),
                'jasa' => $j->detail->where('kode_akun', $akun['pendapatan_jasa'])->sum(fn ($d) => Fungsi::sen($d->kredit)),
                'lebih' => $j->detail->where('kode_akun', $akun['lebih_bayar'])->sum(fn ($d) => Fungsi::sen($d->kredit)),
            ]);

        if ($request->query('unduh') === 'excel') {
            return Fungsi::excel('Cicilan '.$dari.' sd '.$sampai, [[
                'nama' => 'Cicilan', 'judul' => ['DAFTAR CICILAN ANGSURAN MITRA BINAAN', Fungsi::tanggal($dari, 'd F Y').' s.d. '.Fungsi::tanggal($sampai, 'd F Y')],
                'kolom' => ['Tanggal', 'No bukti', 'NK', 'Nama', 'Kabupaten/kota', 'Pokok', 'Jasa', 'Lebih bayar', 'Jumlah', 'Dicatat oleh'],
                'baris' => [
                    ...$daftarCicilan->map(fn ($c) => [$c['jurnal']->tanggal->format('d/m/Y'), $c['jurnal']->no_bukti, (string) $c['jurnal']->no_kontrak, (string) $c['jurnal']->kontrak?->nama_mitra,
                        (string) $c['jurnal']->kontrak?->kabupaten, Fungsi::rp($c['pokok']), Fungsi::rp($c['jasa']), Fungsi::rp($c['lebih']), Fungsi::rp($c['jumlah']), (string) $c['jurnal']->pembuat?->nama])->all(),
                    ['sel' => ['Jumlah', '', '', '', '', Fungsi::rp($daftarCicilan->sum('pokok')), Fungsi::rp($daftarCicilan->sum('jasa')), Fungsi::rp($daftarCicilan->sum('lebih')), Fungsi::rp($daftarCicilan->sum('jumlah')), ''], 'gaya' => 'total'],
                ],
            ]]);
        }

        return view('cicilan', [
            'daftarCicilan' => $daftarCicilan,
            'dari' => $dari,
            'sampai' => $sampai,
            'cari' => $data['cari'] ?? null,
            'pilihanKontrak' => Kontrak::query()->where('status', 'Aktif')->orderBy('no_kontrak')->get(['no_kontrak', 'nama_mitra', 'kabupaten', 'angsuran_bulanan']),
            'pilihKontrak' => $request->string('kontrak')->toString() ?: null,
        ]);
    }

    /** Halaman form input (masih di menu yang sama). */
    public function tambah(Request $request): View
    {
        return $this->index($request)->with('halaman', 'form');
    }

    /** Halaman form ubah: isian terisi data cicilan yang sudah tersimpan. */
    public function ubahForm(Request $request, Jurnal $jurnal): View
    {
        abort_unless($jurnal->jenis === 'Angsuran', 404);
        $jurnal->load(['detail', 'kontrak']);

        return $this->index($request)->with(['halaman' => 'form', 'ubah' => $jurnal, 'bagianLama' => $this->bagian($jurnal)]);
    }

    public function ubah(Request $request, Jurnal $jurnal): RedirectResponse
    {
        abort_unless($jurnal->jenis === 'Angsuran', 404);
        $data = $this->validasi($request, baru: false);

        if (! empty($data['referensi']) && Jurnal::query()->where('referensi', 'mutasi:'.$data['referensi'])->whereKeyNot($jurnal->id)->exists()) {
            return back()->withInput()->withErrors(['referensi' => 'Nomor referensi/mutasi bank ini sudah pernah dicatat pada cicilan lain.']);
        }
        [$jumlah, $bagianManual, $galat] = $this->jumlahDanBagian($request, $data);
        if ($galat) {
            return back()->withInput()->withErrors($galat);
        }

        // Nomor referensi: pakai nomor mutasi baru bila diisi; bila dikosongkan, referensi lama (form/konfirmasi) tetap
        $referensi = ! empty($data['referensi']) ? 'mutasi:'.$data['referensi']
            : (str_starts_with((string) $jurnal->referensi, 'mutasi:') ? 'ubah:'.$jurnal->id : $jurnal->referensi);

        $kontrak = Kontrak::findOrFail($data['no_kontrak']);
        $jurnal = Fungsi::ubahCicilan($jurnal, $kontrak, $data['tanggal'], $jumlah, $data['keterangan'] ?? null, $referensi, $bagianManual);

        return redirect()->route('cicilan', ['dari' => min($data['tanggal'], now()->startOfMonth()->toDateString())])
            ->with('sukses', "Cicilan {$jurnal->no_bukti} ({$kontrak->no_kontrak} a.n. {$kontrak->nama_mitra}) diperbarui menjadi ".Fungsi::rupiah($jumlah).'. Jurnal, kartu piutang, dan laporan ikut diperbarui.');
    }

    /** Pembagian pokok, jasa, dan kelebihan bayar dari baris jurnal cicilan. */
    private function bagian(Jurnal $j): array
    {
        $akun = config('tjsl.akun');

        return [
            'jumlah' => $j->detail->sum(fn ($d) => Fungsi::sen($d->debet)),
            'pokok' => $j->detail->where('kode_akun', $akun['piutang'])->sum(fn ($d) => Fungsi::sen($d->kredit)),
            'jasa' => $j->detail->where('kode_akun', $akun['pendapatan_jasa'])->sum(fn ($d) => Fungsi::sen($d->kredit)),
            'lebih' => $j->detail->where('kode_akun', $akun['lebih_bayar'])->sum(fn ($d) => Fungsi::sen($d->kredit)),
        ];
    }

    private function validasi(Request $request, bool $baru): array
    {
        return $request->validate([
            'no_kontrak' => ['required', 'exists:kontrak,no_kontrak'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'jumlah' => ['required', 'string', 'max:30'],
            'referensi' => ['nullable', 'string', 'max:60'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'token' => [$baru ? 'required' : 'nullable', 'uuid'],
            'manual' => ['nullable', 'boolean'],
            'pokok' => ['nullable', 'required_if:manual,1', 'string', 'max:30'],
            'jasa' => ['nullable', 'required_if:manual,1', 'string', 'max:30'],
        ], ['referensi.max' => 'Nomor referensi terlalu panjang.']);
    }

    /** @return array{0:int, 1:?array, 2:?array} jumlah (sen), pembagian manual, kesalahan */
    private function jumlahDanBagian(Request $request, array $data): array
    {
        $jumlah = Fungsi::sen($data['jumlah']);
        if ($jumlah <= 0) {
            return [$jumlah, null, ['jumlah' => 'Jumlah dibayar harus lebih dari nol.']];
        }
        if (! $request->boolean('manual')) {
            return [$jumlah, null, null];
        }
        $pokok = Fungsi::sen($data['pokok']);
        $jasa = Fungsi::sen($data['jasa']);
        $bagian = ['pokok' => $pokok, 'jasa' => $jasa, 'lebih' => $jumlah - $pokok - $jasa];

        return [$jumlah, $bagian, $bagian['lebih'] < 0 ? ['pokok' => 'Pokok + jasa melebihi jumlah cicilan.'] : null];
    }

    /** Pratinjau pembagian pokok, jasa, dan kelebihan sebelum disimpan. */
    public function rincian(Request $request): JsonResponse
    {
        $data = $request->validate([
            'no_kontrak' => ['required', 'exists:kontrak,no_kontrak'],
            'tanggal' => ['required', 'date'],
            'jumlah' => ['nullable', 'string', 'max:30'],
            'kecuali' => ['nullable', 'integer'],
        ]);

        $kontrak = Kontrak::findOrFail($data['no_kontrak']);
        $jumlah = Fungsi::sen($data['jumlah'] ?? 0);
        $hitung = function () use ($kontrak, $data, $jumlah) {
            $posisi = Fungsi::posisi($kontrak, $data['tanggal']);

            return [$posisi, ($posisi['disalurkan'] && $jumlah > 0) ? Fungsi::bagiCicilan($kontrak, $jumlah, $data['tanggal']) : null];
        };

        // Saat mengubah cicilan, cicilan yang sedang diubah tidak ikut dihitung (sementara, lalu dibatalkan)
        $kecuali = $request->integer('kecuali');
        if ($kecuali > 0) {
            DB::beginTransaction();
            try {
                Jurnal::query()->where('jenis', 'Angsuran')->find($kecuali)?->detail()->delete();
                [$posisi, $bagian] = $hitung();
            } finally {
                DB::rollBack();
            }
        } else {
            [$posisi, $bagian] = $hitung();
        }

        return response()->json([
            'nama' => $kontrak->nama_mitra,
            'wilayah' => $kontrak->kabupaten.', '.$kontrak->provinsi,
            'disalurkan' => $posisi['disalurkan'],
            'angsuran_bulanan' => Fungsi::rupiah($kontrak->angsuran_bulanan),
            'saldo_pokok' => Fungsi::rupiah($posisi['saldo_pokok']),
            'saldo_jasa' => Fungsi::rupiah($posisi['saldo_jasa']),
            'tunggakan' => Fungsi::rupiah($posisi['tunggakan']),
            'kolektibilitas' => $posisi['kolektibilitas'],
            'telat' => $posisi['telat'],
            'bagian' => $bagian ? array_map(fn ($v) => Fungsi::angka($v), $bagian) : null,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $this->validasi($request, baru: true);

        if (! empty($data['referensi']) && Jurnal::query()->where('referensi', 'mutasi:'.$data['referensi'])->exists()) {
            return back()->withInput()->withErrors(['referensi' => 'Nomor referensi/mutasi bank ini sudah pernah dicatat.']);
        }

        $kontrak = Kontrak::findOrFail($data['no_kontrak']);
        [$jumlah, $bagianManual, $galat] = $this->jumlahDanBagian($request, $data);
        if ($galat) {
            return back()->withInput()->withErrors($galat);
        }

        $jurnal = Fungsi::catatCicilan(
            $kontrak,
            $data['tanggal'],
            $jumlah,
            config('tjsl.bank_utama'), // selalu diterima di rekening BRI perusahaan
            $data['keterangan'] ?? null,
            ! empty($data['referensi']) ? 'mutasi:'.$data['referensi'] : 'form:'.$data['token'],
            $request->user(),
            $bagianManual,
        );

        return redirect()->route('cicilan')->with('sukses', "Cicilan {$kontrak->no_kontrak} a.n. {$kontrak->nama_mitra} sebesar ".Fungsi::rupiah($jumlah)." tercatat dengan jurnal {$jurnal->no_bukti}.");
    }
}
