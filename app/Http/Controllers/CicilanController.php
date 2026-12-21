<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanCicilanRequest;
use App\Models\Akun;
use App\Models\Jurnal;
use App\Models\Konfirmasi;
use App\Models\Kontrak;
use App\Support\Fungsi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menu Entry Cicilan. Satu halaman, tiga langkah: cari mitra -> header kontrak -> form entry,
 * dengan tabel hasil di bawahnya. Setiap cicilan langsung menjadi jurnal angsuran
 * (pembagian otomatis: jasa -> pokok tertunggak -> angsuran berikutnya -> kelebihan bayar),
 * sehingga kartu piutang, dashboard, dan laporan langsung terbarui.
 * Koreksi tidak mengubah data lama: dibuat jurnal pembalik + jurnal koreksi + jejak audit.
 */
class CicilanController extends Controller
{
    /** Pilihan penerimaan (PB) => kunci akun di config('tjsl.akun'). */
    public const PB = ['BRI' => 'bank_bri', 'Mandiri' => 'bank_mandiri', 'Kas' => 'kas'];

    public function index(Request $request): View|StreamedResponse|RedirectResponse
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'cari' => ['nullable', 'string', 'max:100'],
            'kontrak' => ['nullable', 'string', 'max:30'],
        ], [
            'sampai.after_or_equal' => 'Tanggal sampai tidak boleh sebelum tanggal dari.',
        ]);

        // Alamat lama /cicilan?kontrak=... diarahkan ke halaman entry
        if (! empty($data['kontrak'])) {
            return redirect()->route('cicilan.tambah', ['kontrak' => $data['kontrak']]);
        }

        // Halaman awal: tombol Entry cicilan + ringkasan + daftar cicilan tercatat per periode
        $dari = $data['dari'] ?? now()->startOfMonth()->toDateString();
        $sampai = $data['sampai'] ?? now()->toDateString();

        $daftarCicilan = Jurnal::query()
            ->where('jenis', 'Angsuran')
            ->whereBetween('tanggal', [$dari, $sampai])
            ->when($data['cari'] ?? null, fn ($q, $v) => $q->whereHas('kontrak', fn ($k) => $k->cari($v)))
            ->with(['detail', 'kontrak', 'pembuat'])
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->get()
            ->map(fn (Jurnal $j) => ['jurnal' => $j, 'pb' => $this->pbDari($j)] + Fungsi::rincianCicilan($j));

        if ($request->query('unduh') === 'excel') {
            return Fungsi::excel('Cicilan '.$dari.' sd '.$sampai, [[
                'nama' => 'Cicilan', 'judul' => ['DAFTAR CICILAN ANGSURAN MITRA BINAAN', Fungsi::tanggal($dari, 'd F Y').' s.d. '.Fungsi::tanggal($sampai, 'd F Y')],
                'kolom' => ['Tanggal', 'No bukti', 'NK', 'Nama', 'Kabupaten/kota', 'Angsuran ke', 'Bayar', 'PB', 'Pokok', 'Jasa', 'Lebih bayar', 'Jumlah', 'Dicatat oleh'],
                'baris' => [
                    ...$daftarCicilan->map(fn ($c) => [$c['jurnal']->tanggal->format('d/m/Y'), $c['jurnal']->no_bukti, (string) $c['jurnal']->no_kontrak, (string) $c['jurnal']->kontrak?->nama_mitra,
                        (string) $c['jurnal']->kontrak?->kabupaten, (string) ($c['jurnal']->no_angsuran ?? ''), $c['jurnal']->jenisBayar(), $c['pb'],
                        Fungsi::rp($c['pokok']), Fungsi::rp($c['jasa']), Fungsi::rp($c['lebih']), Fungsi::rp($c['jumlah']), (string) $c['jurnal']->pembuat?->nama])->all(),
                    ['sel' => ['Jumlah', '', '', '', '', '', '', '', Fungsi::rp($daftarCicilan->sum('pokok')), Fungsi::rp($daftarCicilan->sum('jasa')), Fungsi::rp($daftarCicilan->sum('lebih')), Fungsi::rp($daftarCicilan->sum('jumlah')), ''], 'gaya' => 'total'],
                ],
            ]]);
        }

        return view('cicilan', [
            'halaman' => 'daftar',
            'kontrak' => null,
            'daftarCicilan' => $daftarCicilan,
            'dari' => $dari,
            'sampai' => $sampai,
            'cari' => $data['cari'] ?? null,
        ]);
    }

    /** Halaman Entry cicilan: cari mitra, lalu header kontrak, form, dan tabel hasil. */
    public function tambah(Request $request): View
    {
        $nomor = $request->string('kontrak')->toString();
        if ($nomor !== '' && ($kontrak = Kontrak::with('jaminan')->find($nomor))) {
            return view('cicilan', ['halaman' => 'entry'] + $this->dataEntry($kontrak));
        }

        // Belum memilih mitra: tampilkan konfirmasi pembayaran mitra yang masih menunggu sebagai pilihan cepat
        $menunggu = Konfirmasi::query()->where('status', 'Menunggu')->with('pengguna.kontrak')
            ->orderBy('tanggal_bayar')->orderBy('id')->get()
            ->filter(fn ($k) => $k->pengguna?->kontrak)
            ->groupBy(fn ($k) => $k->pengguna->no_kontrak)
            ->map(fn ($daftar) => [
                'kontrak' => $daftar->first()->pengguna->kontrak,
                'jumlah' => $daftar->sum(fn ($k) => Fungsi::sen($k->jumlah)),
                'banyak' => $daftar->count(),
                'tanggal' => $daftar->max('tanggal_bayar'),
            ])->values();

        return view('cicilan', ['halaman' => 'entry', 'kontrak' => null, 'konfirmasiMenunggu' => $menunggu]);
    }

    /** Autocomplete langkah 1: cari no kontrak atau nama (maks. 10 hasil). */
    public function cari(Request $request): JsonResponse
    {
        $kata = trim((string) $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '');
        if (mb_strlen($kata) < 1) {
            return response()->json([]);
        }

        $hariIni = now()->toDateString();
        $hasil = Kontrak::query()->cari($kata)->orderBy('no_kontrak')->limit(10)->get()
            ->map(function (Kontrak $k) use ($hariIni) {
                $posisi = Fungsi::posisi($k, $hariIni);

                return [
                    'no_kontrak' => $k->no_kontrak,
                    'nama' => $k->nama_mitra,
                    'usaha' => $k->nama_usaha,
                    'lokasi' => trim($k->kabupaten.', '.$k->provinsi, ', '),
                    'kolektibilitas' => $posisi['kolektibilitas'],
                    'url' => route('cicilan.tambah', ['kontrak' => $k->no_kontrak]),
                ];
            });

        return response()->json($hasil);
    }

    /** Pratinjau pembagian pokok, jasa, dan kelebihan sebelum disimpan (logika bagiCicilan yang sama dengan saat simpan). */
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

        // Koreksi: cicilan yang dikoreksi tidak ikut dihitung (sementara, lalu dibatalkan)
        $kecuali = $request->integer('kecuali');
        if ($kecuali > 0) {
            DB::beginTransaction();
            try {
                Jurnal::query()->where('jenis', 'Angsuran')->where('no_kontrak', $kontrak->no_kontrak)->find($kecuali)?->detail()->delete();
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
            // Nilai rupiah (bukan sen) untuk perhitungan di layar
            'nilai' => $bagian ? array_map(fn ($v) => $v / 100, $bagian) : null,
        ]);
    }

    public function simpan(SimpanCicilanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $kontrak = Kontrak::findOrFail($data['no_kontrak']);
        $jumlah = Fungsi::sen($data['jumlah']);
        $bagianManual = $request->boolean('manual') ? $this->bagianManual($data, $jumlah) : null;
        $rekening = config('tjsl.akun.'.self::PB[$data['pb']]);
        $noReferensi = trim((string) ($data['no_referensi'] ?? '')) ?: null;
        $tambahan = ['no_angsuran' => (int) $data['no_angsuran'], 'no_referensi' => $noReferensi];
        $keterangan = trim((string) ($data['keterangan'] ?? '')) ?: null;

        if ($data['bayar'] === 'Koreksi') {
            $lama = Jurnal::findOrFail($data['id_koreksi']);
            $hasil = Fungsi::koreksiCicilan(
                $lama, $kontrak, $data['tanggal'], $jumlah, $rekening, $keterangan,
                'koreksi:'.$data['token'], $tambahan, trim($data['alasan']), $request->user(), $request->ip(), $bagianManual,
            );

            return redirect()->route('cicilan.tambah', ['kontrak' => $kontrak->no_kontrak])
                ->with('sukses', "Koreksi tersimpan: {$lama->no_bukti} dibalik dengan {$hasil['pembalik']->no_bukti}, cicilan yang benar dicatat {$hasil['baru']->no_bukti} sebesar ".Fungsi::rupiah($jumlah).'.')
                ->with('sorot', [$hasil['pembalik']->id, $hasil['baru']->id]);
        }

        $idKonfirmasi = $data['id_konfirmasi'] ?? null;
        $jurnal = DB::transaction(function () use ($request, $kontrak, $data, $jumlah, $rekening, $keterangan, $bagianManual, $tambahan, $idKonfirmasi) {
            $konfirmasi = $idKonfirmasi ? Konfirmasi::query()->lockForUpdate()->findOrFail($idKonfirmasi) : null;
            if ($konfirmasi && $konfirmasi->status === 'Diterima' && $konfirmasi->jurnal) {
                return $konfirmasi->jurnal; // tombol ditekan dua kali
            }

            $jurnal = Fungsi::catatCicilan(
                $kontrak,
                $data['tanggal'],
                $jumlah,
                $rekening,
                $keterangan ?? ($konfirmasi ? "Cicilan {$kontrak->no_kontrak} a.n. {$kontrak->nama_mitra} (konfirmasi #{$konfirmasi->id})" : null),
                $konfirmasi ? 'konfirmasi:'.$konfirmasi->id : 'form:'.$data['token'],
                $request->user(),
                $bagianManual,
                ['bayar' => 'Angsuran'] + $tambahan,
            );

            // Konfirmasi dari Portal Mitra ikut tercatat sebagai Diterima dan tertaut ke jurnal (tidak perlu input dua kali)
            $konfirmasi?->update(['status' => 'Diterima', 'id_jurnal' => $jurnal->id, 'diverifikasi_oleh' => $request->user()->id]);

            return $jurnal;
        });

        return redirect()->route('cicilan.tambah', ['kontrak' => $kontrak->no_kontrak])
            ->with('sukses', "Cicilan {$kontrak->no_kontrak} a.n. {$kontrak->nama_mitra} sebesar ".Fungsi::rupiah($jumlah)." tersimpan dengan jurnal {$jurnal->no_bukti}.")
            ->with('sorot', [$jurnal->id]);
    }

    /** @return array{pokok:int, jasa:int, lebih:int} */
    private function bagianManual(array $data, int $jumlah): array
    {
        $pokok = Fungsi::sen($data['pokok']);
        $jasa = Fungsi::sen($data['jasa']);

        return ['pokok' => $pokok, 'jasa' => $jasa, 'lebih' => $jumlah - $pokok - $jasa];
    }

    /** Nama PB (BRI / Mandiri / Kas) dari akun kas/bank pada jurnal cicilan. */
    private function pbDari(Jurnal $j): string
    {
        $peta = collect(self::PB)->mapWithKeys(fn ($kunci, $nama) => [config('tjsl.akun.'.$kunci) => $nama]);
        $kode = $j->detail->first(fn ($d) => $peta->has($d->kode_akun))?->kode_akun;

        return $kode ? $peta[$kode] : '–';
    }

    /** Data langkah 2-4 untuk satu kontrak. */
    private function dataEntry(Kontrak $kontrak): array
    {
        $hariIni = now()->toDateString();
        $kartu = Fungsi::kartuPiutang($kontrak, $hariIni);
        $akun = config('tjsl.akun');
        $namaAkun = Akun::query()->pluck('nama', 'kode');

        $riwayat = Jurnal::query()
            ->where('jenis', 'Angsuran')->where('no_kontrak', $kontrak->no_kontrak)
            ->with(['detail', 'pembuat', 'dikoreksi'])->withExists('pembalik')
            ->orderBy('tanggal')->orderBy('id')
            ->get()
            ->map(fn (Jurnal $j) => [
                'jurnal' => $j,
                'pb' => $this->pbDari($j),
                'bayar' => $j->jenisBayar(),
                'sudah_dikoreksi' => (bool) $j->pembalik_exists,
                'no_referensi' => $j->no_referensi ?? (str_starts_with((string) $j->referensi, 'mutasi:') ? substr($j->referensi, 7) : null),
            ] + Fungsi::rincianCicilan($j));

        // Pilihan cicilan untuk dikoreksi, beserta baris jurnalnya untuk pratinjau jurnal pembalik
        $bisaDikoreksi = $riwayat
            ->filter(fn ($r) => $r['bayar'] !== 'Pembalik' && ! $r['sudah_dikoreksi'])
            ->values()
            ->map(fn ($r) => [
                'id' => $r['jurnal']->id,
                'label' => $r['jurnal']->no_bukti.' · '.Fungsi::tanggal($r['jurnal']->tanggal).' · '.Fungsi::rupiah($r['jumlah']).($r['jurnal']->no_angsuran ? ' · ke-'.$r['jurnal']->no_angsuran : ''),
                'no_bukti' => $r['jurnal']->no_bukti,
                'tanggal' => $r['jurnal']->tanggal->toDateString(),
                'no_angsuran' => $r['jurnal']->no_angsuran,
                'jumlah' => Fungsi::angka($r['jumlah']),
                'pb' => in_array($r['pb'], array_keys(self::PB), true) ? $r['pb'] : 'BRI',
                'no_referensi' => $r['no_referensi'],
                'baris' => $r['jurnal']->detail->map(fn ($d) => [
                    'akun' => $d->kode_akun.' '.($namaAkun[$d->kode_akun] ?? ''),
                    // dibalik: debet lama menjadi kredit, kredit lama menjadi debet
                    'debet' => Fungsi::sen($d->kredit) / 100,
                    'kredit' => Fungsi::sen($d->debet) / 100,
                ])->values()->all(),
            ]);

        $konfirmasi = Konfirmasi::query()
            ->where('status', 'Menunggu')
            ->whereHas('pengguna', fn ($q) => $q->where('no_kontrak', $kontrak->no_kontrak))
            ->orderBy('tanggal_bayar')->orderBy('id')
            ->get();

        $berikutnya = $kartu['berikutnya'];

        return [
            'kontrak' => $kontrak,
            'posisi' => $kartu['posisi'],
            'berikutnya' => $berikutnya,
            'jatuhTempo' => Fungsi::jatuhTempoAkhir($kontrak),
            'riwayat' => $riwayat,
            'bisaDikoreksi' => $bisaDikoreksi,
            'konfirmasi' => $konfirmasi,
            'noBerikutnya' => $berikutnya['ke'] ?? max(1, (int) $kontrak->lama_bulan),
            'akunPb' => collect(self::PB)->map(fn ($kunci) => $akun[$kunci].' '.($namaAkun[$akun[$kunci]] ?? ''))->all(),
            'akunBagian' => [
                'pokok' => $akun['piutang'].' '.($namaAkun[$akun['piutang']] ?? ''),
                'jasa' => $akun['pendapatan_jasa'].' '.($namaAkun[$akun['pendapatan_jasa']] ?? ''),
                'lebih' => $akun['lebih_bayar'].' '.($namaAkun[$akun['lebih_bayar']] ?? ''),
            ],
            'sorot' => collect(session('sorot', []))->map(fn ($v) => (int) $v)->all(),
        ];
    }

    /** Persen jasa tanpa nol berlebih: 3.00 -> "3", 2.50 -> "2,5". */
    public static function persen(mixed $nilai): string
    {
        return str_replace('.', ',', rtrim(rtrim(number_format((float) $nilai, 2, '.', ''), '0'), '.'));
    }
}
