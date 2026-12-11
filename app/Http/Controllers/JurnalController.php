<?php

namespace App\Http\Controllers;

use App\Models\Jurnal;
use App\Models\Kontrak;
use App\Support\Fungsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu Entry Jurnal: daftar jurnal (otomatis dan manual) per jenis:
 * angsuran, penyaluran, piutang, penyisihan, pendapatan, beban, saldo awal, umum.
 * Jurnal manual yang diberi nomor kontrak langsung masuk kartu piutang.
 */
class JurnalController extends Controller
{
    /** Tab jurnal umum: kunci => [judul, jenis jurnal]. */
    public const KELOMPOK = [
        'angsuran' => ['Jurnal Angsuran', ['Angsuran']],
        'penyaluran' => ['Jurnal Penyaluran', ['Penyaluran']],
        'piutang' => ['Jurnal Piutang', ['Piutang', 'Penyisihan']],
        'beban-pendapatan' => ['Jurnal Beban & Pendapatan', ['Beban', 'Pendapatan']],
        'lainnya' => ['Saldo Awal & Umum', ['Saldo Awal', 'Umum']],
    ];

    public function index(Request $request): View|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        $filter = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'jenis' => ['nullable', Rule::in(Jurnal::JENIS)],
            'kelompok' => ['nullable', Rule::in(array_keys(self::KELOMPOK))],
            'sumber' => ['nullable', Rule::in(['otomatis', 'manual'])],
            'cari' => ['nullable', 'string', 'max:100'],
            'lihat' => ['nullable', 'integer'],
        ]);
        $dari = $filter['dari'] ?? now()->startOfMonth()->toDateString();
        $sampai = $filter['sampai'] ?? now()->endOfMonth()->toDateString();

        $daftarJurnal = Jurnal::query()
            ->whereBetween('tanggal', [$dari, $sampai])
            ->when($filter['jenis'] ?? null, fn ($q, $v) => $q->where('jenis', $v))
            ->when($filter['kelompok'] ?? null, fn ($q, $v) => $q->whereIn('jenis', self::KELOMPOK[$v][1]))
            ->when(($filter['sumber'] ?? null) === 'otomatis', fn ($q) => $q->where('otomatis', true))
            ->when(($filter['sumber'] ?? null) === 'manual', fn ($q) => $q->where('otomatis', false))
            ->when($filter['cari'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('no_bukti', 'like', "%{$v}%")
                ->orWhere('no_kontrak', 'like', "%{$v}%")->orWhere('keterangan', 'like', "%{$v}%")))
            ->with(['detail.akun', 'pembuat'])
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->paginate(30)->withQueryString();

        if ($request->query('unduh') === 'excel') {
            $baris = [];
            foreach (\App\Models\Jurnal::query()->whereBetween('tanggal', [$dari, $sampai])
                ->when($filter['jenis'] ?? null, fn ($q, $v) => $q->where('jenis', $v))
                ->when($filter['kelompok'] ?? null, fn ($q, $v) => $q->whereIn('jenis', self::KELOMPOK[$v][1]))
                ->with('detail.akun')->orderBy('tanggal')->orderBy('id')->get() as $j) {
                foreach ($j->detail as $d) {
                    $baris[] = [$j->tanggal->format('d/m/Y'), $j->no_bukti, $j->jenis, (string) $j->no_kontrak, $j->keterangan, $d->kode_akun, $d->akun->nama,
                        Fungsi::rp(Fungsi::sen($d->debet)), Fungsi::rp(Fungsi::sen($d->kredit)), $j->otomatis ? 'Otomatis' : 'Manual'];
                }
            }

            return Fungsi::excel('Jurnal Umum '.$dari.' sd '.$sampai, [[
                'nama' => 'Jurnal Umum', 'judul' => ['JURNAL UMUM', Fungsi::tanggal($dari, 'd F Y').' s.d. '.Fungsi::tanggal($sampai, 'd F Y')],
                'kolom' => ['Tanggal', 'No bukti', 'Jenis', 'NK', 'Keterangan', 'Kode akun', 'Nama akun', 'Debet', 'Kredit', 'Dibuat'],
                'baris' => $baris,
            ]]);
        }

        $belumDijurnal = \App\Models\Penyaluran::query()->whereNull('id_jurnal')->count()
            + \App\Models\Konfirmasi::query()->where('status', 'Diterima')->whereNull('id_jurnal')->count();

        return view('jurnal', [
            'belumDijurnal' => $belumDijurnal,
            'daftarJurnal' => $daftarJurnal,
            'filter' => $filter,
            'dari' => $dari,
            'sampai' => $sampai,
            'pilihanAkun' => Fungsi::pilihanAkun(),
            'pilihanKontrak' => Kontrak::query()->orderBy('no_kontrak')->get(['no_kontrak', 'nama_mitra']),
            'lihat' => isset($filter['lihat']) ? Jurnal::with(['detail.akun', 'pembuat', 'kontrak'])->find($filter['lihat']) : null,
        ]);
    }

    /** Halaman form input (masih di menu yang sama). */
    public function tambah(Request $request): View
    {
        return $this->index($request)->with('halaman', 'form');
    }

    /** Generate jurnal otomatis untuk penyaluran dan angsuran yang belum berjurnal. */
    public function generate(Request $request): RedirectResponse
    {
        $hasil = Fungsi::generateJurnal($request->user());
        $jumlah = $hasil['penyaluran'] + $hasil['angsuran'];

        return back()->with($jumlah ? 'sukses' : 'peringatan', $jumlah
            ? "Jurnal otomatis dibuat: {$hasil['penyaluran']} penyaluran dan {$hasil['angsuran']} angsuran."
            : 'Semua penyaluran dan angsuran yang disetujui sudah berjurnal. Tidak ada yang perlu di-generate.');
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'jenis' => ['required', Rule::in(Jurnal::JENIS)],
            'no_kontrak' => ['nullable', 'exists:kontrak,no_kontrak'],
            'keterangan' => ['required', 'string', 'max:255'],
            'token' => ['required', 'uuid'],
            'baris' => ['required', 'array', 'min:2', 'max:30'],
            'baris.*.kode_akun' => ['nullable', 'exists:akun,kode'],
            'baris.*.debet' => ['nullable', 'string', 'max:30'],
            'baris.*.kredit' => ['nullable', 'string', 'max:30'],
        ], ['baris.*.kode_akun.exists' => 'Ada akun yang tidak dikenal.']);

        if (in_array($data['jenis'], ['Angsuran', 'Penyaluran'], true) && empty($data['no_kontrak'])) {
            return back()->withInput()->withErrors(['no_kontrak' => "Jurnal {$data['jenis']} wajib memilih nomor kontrak."]);
        }

        $baris = [];
        foreach ($data['baris'] as $b) {
            if (empty($b['kode_akun'])) {
                continue;
            }
            $baris[] = [$b['kode_akun'], Fungsi::sen($b['debet'] ?? 0), Fungsi::sen($b['kredit'] ?? 0)];
        }

        $jurnal = Fungsi::simpanJurnal([
            'tanggal' => $data['tanggal'],
            'jenis' => $data['jenis'],
            'no_kontrak' => $data['no_kontrak'] ?? null,
            'keterangan' => $data['keterangan'],
            'referensi' => 'form:'.$data['token'],
            'otomatis' => false,
        ], $baris, $request->user());

        return redirect()->route('jurnal', ['lihat' => $jurnal->id, 'dari' => $data['tanggal'], 'sampai' => $data['tanggal']])
            ->with('sukses', "Jurnal {$jurnal->no_bukti} tersimpan.");
    }
}
