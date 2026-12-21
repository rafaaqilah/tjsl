<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatatPenagihanRequest;
use App\Http\Requests\UnggahBuktiPenagihanRequest;
use App\Models\BuktiPenagihan;
use App\Models\Kontrak;
use App\Models\Penagihan;
use App\Models\Penyaluran;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Support\Fungsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu Tunggakan & Surat Tagih: daftar Mitra Binaan yang menunggak, monitoring penagihan
 * (kapan terakhir di-WhatsApp/telepon/dikunjungi), penerbitan surat tagih, dan cetak surat.
 */
class TagihanController extends Controller
{
    /** Kolom yang bisa diurutkan di tabel Data Tunggakan. */
    public const URUTAN = ['no_kontrak', 'nama', 'lokasi', 'kewajiban', 'cicilan', 'tunggakan', 'tahun', 'umur', 'kolektibilitas', 'terakhir'];

    /** Pilihan urutan untuk daftar kartu Data Tunggakan (kolom:arah => label). */
    public const PILIHAN_URUT = [
        'tunggakan:desc' => 'Tunggakan terbesar', 'tunggakan:asc' => 'Tunggakan terkecil',
        'umur:desc' => 'Umur tunggakan terlama', 'umur:asc' => 'Umur tunggakan terbaru',
        'kewajiban:desc' => 'Kewajiban terbesar', 'cicilan:desc' => 'Jumlah cicilan terbesar',
        'no_kontrak:asc' => 'No kontrak (A–Z)', 'nama:asc' => 'Nama (A–Z)', 'lokasi:asc' => 'Lokasi (A–Z)',
        'tahun:desc' => 'Tahun penyaluran terbaru', 'kolektibilitas:desc' => 'Kolektibilitas terburuk',
        'terakhir:asc' => 'Penagihan terakhir paling lama',
    ];

    /** Rentang umur tunggakan (hari): < 3 bulan, 3–6 bulan, > 6 bulan. 1 bulan = 30 hari. */
    public const UMUR = ['kurang3' => '< 3 bulan', 'tiga_enam' => '3–6 bulan', 'lebih6' => '> 6 bulan'];

    public function index(Request $request): View|\Symfony\Component\HttpFoundation\Response
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', Rule::in(array_keys(config('tjsl.wilayah')))],
            'kabupaten' => ['nullable', 'string', 'max:60'],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'kolektibilitas' => ['nullable', Rule::in(array_keys(config('tjsl.kolektibilitas')))],
            'umur' => ['nullable', Rule::in(array_keys(self::UMUR))],
            'urut' => ['nullable', Rule::in(self::URUTAN)],
            'arah' => ['nullable', Rule::in(['asc', 'desc'])],
            'urutan' => ['nullable', Rule::in(array_keys(self::PILIHAN_URUT))],
            'tab' => ['nullable', Rule::in(['tunggakan', 'surat', 'riwayat'])],
        ]);
        $tab = $filter['tab'] ?? 'tunggakan';
        $tanggal = now()->toDateString();

        $semua = self::dataTunggakan($tanggal, $filter);
        if (! empty($filter['urutan'])) {
            [$filter['urut'], $filter['arah']] = explode(':', $filter['urutan']);
        }
        $urut = $filter['urut'] ?? 'tunggakan';
        $arah = $filter['arah'] ?? ($urut === 'tunggakan' && ! isset($filter['urut']) ? 'desc' : 'asc');
        $diurut = self::urutkan($semua, $urut, $arah);

        if ($tab === 'tunggakan' && $request->query('unduh') === 'excel') {
            return $this->unduhExcel($diurut, $filter, $tanggal);
        }
        if ($tab === 'tunggakan' && $request->query('unduh') === 'pdf') {
            return Pdf::loadView('pdf.data-tunggakan', ['baris' => $diurut, 'filter' => $filter, 'tanggal' => $tanggal, 'ringkasan' => self::ringkasan($diurut)])
                ->setPaper('a4', 'landscape')
                ->download('Data Tunggakan '.$tanggal.'.pdf');
        }

        $halaman = LengthAwarePaginator::resolveCurrentPage('hal');
        $daftar = new LengthAwarePaginator($diurut->forPage($halaman, 20)->values(), $diurut->count(), 20, $halaman, [
            'path' => $request->url(), 'pageName' => 'hal', 'query' => $request->except('hal'),
        ]);

        return view('tagihan', [
            'daftarTunggakan' => $daftar,
            'ringkasan' => self::ringkasan($diurut),
            'jumlahMenunggak' => $tab === 'tunggakan' ? $diurut->count() : self::dataTunggakan($tanggal, [])->count(),
            'urut' => $urut,
            'arah' => $arah,
            'tahunTersedia' => self::dataTunggakan($tanggal, [])->pluck('tahun')->filter()->unique()->sortDesc()->values(),
            'suratTerbit' => Penagihan::query()->where('cara', 'Surat')->with(['kontrak', 'bukti'])->orderByDesc('tanggal')->orderByDesc('id')->paginate(20, ['*'], 'hal_surat')->withQueryString(),
            'riwayat' => Penagihan::query()->with(['kontrak', 'pembuat', 'bukti'])->orderByDesc('tanggal')->orderByDesc('id')->paginate(25, ['*'], 'hal_riwayat')->withQueryString(),
            'filter' => $filter,
            'tab' => $tab,
        ]);
    }

    /**
     * Data tunggakan per kontrak (semua nilai uang dalam sen):
     * kewajiban = angsuran (pokok + jasa) yang jatuh tempo s.d. hari ini; cicilan = yang sudah dibayar (terjurnal/terverifikasi);
     * tunggakan = kewajiban − cicilan (hanya > 0); umur = hari sejak jatuh tempo angsuran tertua yang belum lunas, bulan = hari ÷ 30.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function dataTunggakan(string $tanggal, array $filter): Collection
    {
        $baris = Fungsi::daftarPosisi($tanggal, array_intersect_key($filter, array_flip(['cari', 'provinsi', 'kabupaten'])))
            ->filter(fn ($b) => $b['posisi']['tunggakan'] > 0)->values();

        $nomor = $baris->pluck('kontrak.no_kontrak')->all();
        $salur = Penyaluran::query()->whereIn('no_kontrak', $nomor)->pluck('tanggal', 'no_kontrak');
        $terakhir = Penagihan::query()->whereIn('no_kontrak', $nomor)->orderByDesc('tanggal')->orderByDesc('id')->get()->unique('no_kontrak')->keyBy('no_kontrak');
        $aturan = config('tjsl.penagihan');

        return $baris->map(function ($b) use ($salur, $terakhir, $aturan) {
            [$k, $p] = [$b['kontrak'], $b['posisi']];
            $realisasi = $k->tanggal_realisasi ?? ($salur[$k->no_kontrak] ?? null);
            $bulan = intdiv($p['telat'], 30);
            $saran = match (true) {
                $p['telat'] > $aturan['kunjungan_lebih_dari_bulan'] * 30 => 'Kunjungan',
                $p['telat'] >= $aturan['surat_mulai_bulan'] * 30 => 'Kirim Surat Tagihan',
                default => 'Hubungi (WA/Telepon)',
            };

            return [
                'kontrak' => $k,
                'no_kontrak' => $k->no_kontrak,
                'nama' => $k->nama_mitra,
                'alamat' => $k->alamat_usaha ?: null,
                'kabupaten' => $k->kabupaten,
                'provinsi' => $k->provinsi,
                'kewajiban' => $p['kewajiban'],
                'cicilan' => $p['angsuran_jumlah'],
                'tunggakan' => $p['tunggakan'],
                'tahun' => $realisasi ? Carbon::parse($realisasi)->year : null,
                'telat' => $p['telat'],
                'umur_bulan' => $bulan,
                'angsuran_tunggak' => $p['bulan_tunggak'],
                'kolektibilitas' => $p['kolektibilitas'],
                'terakhir' => $terakhir[$k->no_kontrak] ?? null,
                'saran' => $saran,
            ];
        })
            ->when($filter['tahun'] ?? null, fn ($c, $v) => $c->filter(fn ($r) => (int) $r['tahun'] === (int) $v))
            ->when($filter['kolektibilitas'] ?? null, fn ($c, $v) => $c->filter(fn ($r) => $r['kolektibilitas'] === $v))
            ->when($filter['umur'] ?? null, fn ($c, $v) => $c->filter(fn ($r) => match ($v) {
                'kurang3' => $r['telat'] < 90,
                'tiga_enam' => $r['telat'] >= 90 && $r['telat'] <= 180,
                default => $r['telat'] > 180,
            }))
            ->values();
    }

    /** @param  Collection<int, array<string, mixed>>  $data */
    public static function urutkan(Collection $data, string $kolom, string $arah): Collection
    {
        $urutanKol = array_flip(array_keys(config('tjsl.kolektibilitas')));
        $kunci = fn ($r) => match ($kolom) {
            'nama' => mb_strtolower($r['nama']),
            'lokasi' => mb_strtolower($r['kabupaten'].' '.$r['provinsi']),
            'tahun' => (int) $r['tahun'],
            'umur' => $r['telat'],
            'kolektibilitas' => $urutanKol[$r['kolektibilitas']] ?? 99,
            'terakhir' => $r['terakhir']?->tanggal?->timestamp ?? 0,
            default => $r[$kolom],
        };

        return ($arah === 'desc' ? $data->sortByDesc($kunci) : $data->sortBy($kunci))->values();
    }

    /** @param  Collection<int, array<string, mixed>>  $data */
    public static function ringkasan(Collection $data): array
    {
        return [
            'jumlah' => $data->count(),
            'total' => $data->sum('tunggakan'),
            'kategori' => collect(array_keys(config('tjsl.kolektibilitas')))->mapWithKeys(fn ($k) => [$k => [
                'jumlah' => $data->where('kolektibilitas', $k)->count(),
                'tunggakan' => $data->where('kolektibilitas', $k)->sum('tunggakan'),
            ]])->all(),
        ];
    }

    private function unduhExcel(Collection $data, array $filter, string $tanggal): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return Fungsi::excel('Data Tunggakan '.$tanggal, [[
            'nama' => 'Data Tunggakan',
            'judul' => ['DATA TUNGGAKAN MITRA BINAAN', 'Per '.Fungsi::tanggal($tanggal, 'd F Y').(self::keteranganFilter($filter) ? ' · '.self::keteranganFilter($filter) : '')],
            'kolom' => ['No Kontrak', 'Nama', 'Kabupaten/kota', 'Provinsi', 'Kewajiban', 'Jumlah Cicilan', 'Tunggakan', 'Tahun penyaluran',
                'Umur tunggakan (bulan)', 'Telat (hari)', 'Angsuran tertunggak', 'Kolektibilitas', 'Penagihan terakhir', 'Saran tindakan'],
            'baris' => [
                ...$data->map(fn ($r) => [$r['no_kontrak'], $r['nama'], $r['kabupaten'], $r['provinsi'],
                    Fungsi::rp($r['kewajiban']), Fungsi::rp($r['cicilan']), Fungsi::rp($r['tunggakan']), $r['tahun'] ?? '',
                    $r['umur_bulan'], $r['telat'], $r['angsuran_tunggak'], $r['kolektibilitas'],
                    $r['terakhir'] ? $r['terakhir']->tanggal->format('d/m/Y').' · '.$r['terakhir']->cara : '', $r['saran']])->all(),
                ['sel' => ['Jumlah', $data->count().' mitra', '', '', Fungsi::rp($data->sum('kewajiban')), Fungsi::rp($data->sum('cicilan')), Fungsi::rp($data->sum('tunggakan')), '', '', '', '', '', '', ''], 'gaya' => 'total'],
            ],
        ]]);
    }

    /** Teks filter aktif untuk judul ekspor/cetak. */
    public static function keteranganFilter(array $filter): string
    {
        return collect([
            ($filter['cari'] ?? null) ? 'Cari "'.$filter['cari'].'"' : null,
            $filter['kabupaten'] ?? null,
            ($filter['provinsi'] ?? null) && ! ($filter['kabupaten'] ?? null) ? 'Provinsi '.$filter['provinsi'] : null,
            ($filter['tahun'] ?? null) ? 'Tahun penyaluran '.$filter['tahun'] : null,
            ($filter['kolektibilitas'] ?? null) ? $filter['kolektibilitas'] : null,
            ($filter['umur'] ?? null) ? 'Umur '.self::UMUR[$filter['umur']] : null,
        ])->filter()->join(' · ');
    }

    /** Halaman form catat penagihan untuk satu kontrak. */
    public function formCatat(Kontrak $kontrak): View
    {
        return view('tagihan', [
            'formCatat' => true,
            'kontrak' => $kontrak,
            'posisi' => Fungsi::posisi($kontrak, now()->toDateString()),
            'riwayatKontrak' => Penagihan::query()->with('bukti')->where('no_kontrak', $kontrak->no_kontrak)->orderByDesc('tanggal')->orderByDesc('id')->limit(10)->get(),
        ]);
    }

    /** Catat penagihan lewat WhatsApp, telepon, atau kunjungan, beserta bukti penagihan. */
    public function catat(CatatPenagihanRequest $request): RedirectResponse
    {
        $data = collect($request->validated())->except('bukti')->all();
        $kontrak = Kontrak::findOrFail($data['no_kontrak']);
        $posisi = Fungsi::posisi($kontrak, $data['tanggal']);

        // Data penagihan + file bukti dalam satu transaksi: bila unggah gagal, penagihan tidak tersimpan
        $this->dalamTransaksi(function (array &$tersimpan) use ($data, $posisi, $request) {
            $penagihan = Penagihan::create($data + [
                'tunggakan' => Fungsi::desimal($posisi['tunggakan']),
                'telat' => $posisi['telat'],
                'kolektibilitas' => $posisi['kolektibilitas'],
                'dibuat_oleh' => $request->user()->id,
            ]);
            $this->simpanBukti($penagihan, $request->file('bukti', []), $request->user()->id, $tersimpan);
        });

        $pesan = "Penagihan {$data['cara']} ke {$kontrak->nama_mitra} ({$kontrak->no_kontrak}) tercatat.";

        // Dari panel di tabel Data Tunggakan: kembali ke tabel dengan filter yang sama
        return $request->boolean('kembali') ? back()->with('sukses', $pesan) : redirect()->route('tagihan')->with('sukses', $pesan);
    }

    /** Unggah bukti untuk penagihan yang sudah ada (scan/foto surat tagih yang dikirim). */
    public function unggahBukti(UnggahBuktiPenagihanRequest $request, Penagihan $penagihan): RedirectResponse
    {
        $this->dalamTransaksi(function (array &$tersimpan) use ($penagihan, $request) {
            $this->simpanBukti($penagihan, $request->file('bukti', []), $request->user()->id, $tersimpan);
        });

        return back()->with('sukses', 'Bukti '.($penagihan->nomor_surat ? 'surat '.$penagihan->nomor_surat : 'penagihan').' berhasil diunggah.');
    }

    /** Buka/unduh file bukti penagihan (hanya pegawai Unit TJSL, dibatasi middleware route). */
    public function lihatBukti(BuktiPenagihan $bukti): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $disk = Storage::disk('penagihan');
        abort_unless($disk->exists($bukti->path), 404, 'File bukti tidak ditemukan.');

        return $disk->response($bukti->path, $bukti->nama_file, ['Content-Type' => $bukti->mime]);
    }

    /**
     * Jalankan simpan data + file dalam satu DB transaction. File yang sudah tertulis
     * dihapus lagi bila terjadi kegagalan, supaya tidak ada file yatim.
     */
    private function dalamTransaksi(callable $kerja): void
    {
        $tersimpan = [];
        try {
            DB::transaction(function () use ($kerja, &$tersimpan) {
                $kerja($tersimpan);
            });
        } catch (\Throwable $e) {
            if ($tersimpan) {
                Storage::disk('penagihan')->delete($tersimpan);
            }
            report($e);
            throw ValidationException::withMessages(['bukti' => 'Bukti penagihan gagal disimpan, data penagihan tidak dicatat. Silakan coba lagi.']);
        }
    }

    /** @param  array<int, UploadedFile>  $files  @param  array<int, string>  $tersimpan */
    private function simpanBukti(Penagihan $penagihan, array $files, ?int $idUser, array &$tersimpan): void
    {
        foreach ($files as $file) {
            $path = $file->store((string) $penagihan->id, 'penagihan');
            if (! $path) {
                throw new \RuntimeException('Gagal menyimpan file bukti penagihan.');
            }
            $tersimpan[] = $path;
            BuktiPenagihan::create([
                'id_penagihan' => $penagihan->id,
                'nama_file' => mb_substr($file->getClientOriginalName(), 0, 255),
                'path' => $path,
                'mime' => $file->getMimeType() ?: $file->getClientMimeType(),
                'ukuran' => $file->getSize(),
                'diunggah_oleh' => $idUser,
            ]);
        }
    }

    /** Terbitkan surat tagih bernomor untuk satu kontrak. */
    public function terbitkan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'no_kontrak' => ['required', 'exists:kontrak,no_kontrak'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'pdf' => ['nullable', 'boolean'],
        ]);
        $kontrak = Kontrak::findOrFail($data['no_kontrak']);
        $posisi = Fungsi::posisi($kontrak, $data['tanggal']);
        if ($posisi['tunggakan'] <= 0) {
            return back()->with('galat', "Kontrak {$kontrak->no_kontrak} tidak punya tunggakan, surat tagih tidak perlu diterbitkan.");
        }

        $surat = DB::transaction(function () use ($data, $kontrak, $posisi, $request) {
            $awalan = 'ST-'.Carbon::parse($data['tanggal'])->format('Y/m').'/';
            $terakhir = Penagihan::query()->where('nomor_surat', 'like', $awalan.'%')->lockForUpdate()->max('nomor_surat');
            $urut = $terakhir ? (int) substr($terakhir, -3) + 1 : 1;

            return Penagihan::create([
                'no_kontrak' => $kontrak->no_kontrak,
                'tanggal' => $data['tanggal'],
                'cara' => 'Surat',
                'nomor_surat' => $awalan.str_pad((string) $urut, 3, '0', STR_PAD_LEFT),
                'surat_ke' => Penagihan::query()->where('no_kontrak', $kontrak->no_kontrak)->where('cara', 'Surat')->count() + 1,
                'tunggakan' => Fungsi::desimal($posisi['tunggakan']),
                'telat' => $posisi['telat'],
                'kolektibilitas' => $posisi['kolektibilitas'],
                'dibuat_oleh' => $request->user()->id,
            ]);
        });

        if ($request->boolean('pdf')) {
            // Dari tabel Data Tunggakan: kembali ke tabel dan PDF surat langsung diunduh
            return back()->with('sukses', "Surat tagih {$surat->nomor_surat} untuk {$kontrak->nama_mitra} berhasil dibuat.")
                ->with('unduh_pdf', route('tagihan.pdf', $surat));
        }

        return redirect()->route('tagihan', ['tab' => 'surat'])->with('sukses', "Surat tagih {$surat->nomor_surat} untuk {$kontrak->nama_mitra} diterbitkan. Klik Cetak untuk mencetak.");
    }

    public function cetak(Penagihan $surat): View
    {
        abort_unless($surat->cara === 'Surat', 404);
        $kontrak = $surat->kontrak;

        return view('tagihan', [
            'cetak' => $surat,
            'kontrak' => $kontrak,
            'posisi' => Fungsi::posisi($kontrak, $surat->tanggal->toDateString()),
        ]);
    }

    /** Unduh surat tagih sebagai PDF (format surat tagihan perusahaan). */
    public function pdf(Penagihan $surat): \Symfony\Component\HttpFoundation\Response
    {
        abort_unless($surat->cara === 'Surat', 404);
        $kontrak = $surat->kontrak;
        $logo = public_path('img/logo-inti.png');

        return Pdf::loadView('pdf.surat-tagih', [
            'surat' => $surat,
            'kontrak' => $kontrak,
            'posisi' => Fungsi::posisi($kontrak, $surat->tanggal->toDateString()),
            'logo' => is_file($logo) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logo)) : null,
        ])->setPaper('a4')->download('Surat Tagih '.str_replace('/', '-', $surat->nomor_surat).'.pdf');
    }
}
