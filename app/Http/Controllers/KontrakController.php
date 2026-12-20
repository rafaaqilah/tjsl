<?php

namespace App\Http\Controllers;

use App\Models\Kontrak;
use App\Models\Proposal;
use App\Support\Fungsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu Kontrak: pembuatan kontrak dari proposal yang Diterima (alur: Proposal → Survei → Keputusan → Kontrak),
 * ketentuan pinjaman per nomor kontrak, status, dan status penyaluran dana.
 * Data identitas mitra tetap disimpan di tabel kontrak (satu baris = satu Mitra Binaan).
 */
class KontrakController extends Controller
{
    public const STATUS = ['Aktif', 'Lunas', 'Hapus Buku'];

    public function index(Request $request): View
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(self::STATUS)],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);

        $daftarKontrak = Kontrak::query()
            ->cari($filter['cari'] ?? null)
            ->when($filter['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filter['tahun'] ?? null, fn ($q, $v) => $q->whereYear('tanggal_kontrak', $v))
            ->withCount('jaminan')
            ->with(['pengguna', 'penyaluran'])
            ->orderByDesc('tanggal_kontrak')->orderBy('no_kontrak')
            ->paginate(25)->withQueryString();

        $mutasi = Fungsi::mutasiKontrak(now()->toDateString(), $daftarKontrak->pluck('no_kontrak')->all());

        // Proposal yang sudah diputuskan DITERIMA dan belum dibuatkan kontrak
        $proposalLayak = Proposal::query()->where('status', 'Diterima')->doesntHave('kontrak')
            ->withMax('survei', 'tanggal')->with(['survei' => fn ($q) => $q->orderByDesc('tanggal')->orderByDesc('id')])->orderBy('tanggal')->get();
        $dariProposal = $request->integer('proposal') ? $proposalLayak->firstWhere('id', $request->integer('proposal')) : null;

        return view('kontrak', [
            'daftarKontrak' => $daftarKontrak,
            'disalurkan' => collect($mutasi)->filter(fn ($m) => $m['disalurkan'])->keys()->all(),
            'filter' => $filter,
            'ubah' => $request->filled('ubah') ? Kontrak::find($request->string('ubah')) : null,
            'proposalLayak' => $proposalLayak,
            'dariProposal' => $dariProposal,
        ]);
    }

    /** Overview lengkap satu kontrak: ketentuan, realisasi, jatuh tempo, posisi piutang, mutasi bermasalah, jaminan. */
    public function lihat(Kontrak $kontrak): View
    {
        $kontrak->load(['penyaluran', 'jaminan', 'pengguna', 'proposal.survei']);
        $hariIni = now()->toDateString();
        $posisi = Fungsi::posisi($kontrak, $hariIni);

        return view('kontrak-lihat', [
            'k' => $kontrak,
            'posisi' => $posisi,
            'jatuhTempo' => Fungsi::jatuhTempoAkhir($kontrak),
            'realisasi' => Fungsi::tanggalRealisasi($kontrak),
            'bermasalah' => Fungsi::tanggalBermasalah($posisi, $hariIni),
        ]);
    }

    /** Halaman form tambah kontrak (masih di menu yang sama). */
    public function tambah(Request $request): View
    {
        return $this->index($request)->with('halaman', 'tambah');
    }

    /** Simpan kontrak baru (sebelumnya di menu Mitra Binaan). Field wajib/opsional tidak berubah. */
    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate(array_merge(MitraBinaanController::aturanIdentitas($request), [
            'no_kontrak' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-\/]+$/', 'unique:kontrak,no_kontrak'],
            'id_proposal' => ['nullable', 'integer', Rule::exists('proposal', 'id')->where('status', 'Diterima')],
            'tanggal_kontrak' => ['required', 'date'],
            'mulai_cicil' => ['required', 'date', 'after_or_equal:tanggal_kontrak'],
            'lama_bulan' => ['required', 'integer', 'min:1', 'max:36'],
            'pinjaman' => ['required', 'string', 'max:30'],
            'persen_jasa' => ['required', 'numeric', 'min:0', 'max:100'],
            'no_briva' => ['nullable', 'string', 'max:30'],
        ]), [
            'no_kontrak.unique' => 'Nomor kontrak sudah dipakai.',
            'no_kontrak.regex' => 'Nomor kontrak hanya boleh huruf, angka, tanda - atau /.',
            'id_proposal.exists' => 'Proposal tidak ditemukan atau belum berstatus Diterima.',
            'kabupaten.in' => 'Kabupaten/kota tidak sesuai provinsi yang dipilih.',
            'lama_bulan.max' => 'Lama pinjaman paling lama 36 bulan (3 tahun) sesuai PER-1/MBU/03/2023.',
            'mulai_cicil.after_or_equal' => 'Mulai cicil tidak boleh sebelum tanggal kontrak.',
        ]);

        if ($galat = $this->periksaTanggalSurvei($data['id_proposal'] ?? null, $data['tanggal_kontrak'])) {
            return back()->withInput()->withErrors(['tanggal_kontrak' => $galat]);
        }

        $pinjaman = Fungsi::sen($data['pinjaman']);
        if ($pinjaman <= 0) {
            return back()->withInput()->withErrors(['pinjaman' => 'Nilai pinjaman harus lebih dari nol.']);
        }
        $maks = Fungsi::sen((string) config('tjsl.maks_pinjaman'));
        if ($pinjaman > $maks) {
            return back()->withInput()->withErrors(['pinjaman' => 'Pinjaman paling banyak '.Fungsi::rupiah($maks).'.']);
        }
        // Pinjaman tidak boleh melebihi nilai yang disetujui pada keputusan proposal
        $disetujui = ! empty($data['id_proposal']) ? Proposal::query()->whereKey($data['id_proposal'])->value('nilai_disetujui') : null;
        if ($disetujui !== null && $pinjaman > Fungsi::sen($disetujui)) {
            return back()->withInput()->withErrors(['pinjaman' => 'Pinjaman tidak boleh melebihi nilai yang disetujui ('.Fungsi::rupiah($disetujui).').']);
        }
        $jasa = Fungsi::hitungJasa($pinjaman, (float) $data['persen_jasa'], (int) $data['lama_bulan']);

        DB::transaction(function () use ($data, $pinjaman, $jasa) {
            Kontrak::create(array_merge($data, [
                'pinjaman' => Fungsi::desimal($pinjaman),
                'jasa' => Fungsi::desimal($jasa),
                'angsuran_bulanan' => Fungsi::desimal(Fungsi::angsuranBulanan($pinjaman, $jasa, (int) $data['lama_bulan'])),
                'status' => 'Aktif',
            ]));

            if (! empty($data['id_proposal'])) {
                Proposal::query()->whereKey($data['id_proposal'])->update(['status' => 'Dikontrakkan']);
            }
        });

        $no = $data['no_kontrak'];

        return redirect()->route('kontrak')->with('sukses', "Kontrak {$no} a.n. {$data['nama_mitra']} berhasil dibuat.")
            ->with('langkah', [
                ['Catat Jaminan', route('jaminan.tambah', ['kontrak' => $no])],
                ['Buat Akun Mitra', route('akun-mitra', ['cari' => $no])],
                ['Catat Penyaluran Dana', route('penyaluran.tambah', ['kontrak' => $no])],
            ]);
    }

    /** Tanggal kontrak tidak boleh sebelum tanggal keputusan (atau survei) proposalnya (urutan alur proses bisnis). */
    private function periksaTanggalSurvei(?int $idProposal, string $tanggalKontrak): ?string
    {
        if (! $idProposal) {
            return null;
        }
        $proposal = Proposal::query()->withMax('survei', 'tanggal')->find($idProposal);
        if ($proposal?->tanggal_keputusan) {
            $batas = $proposal->tanggal_keputusan;
            $nama = 'tanggal keputusan';
        } else {
            $batas = $proposal?->survei_max_tanggal ?? $proposal?->tanggal;
            $nama = 'tanggal survei';
        }
        if ($batas && \Illuminate\Support\Carbon::parse($tanggalKontrak)->lt(\Illuminate\Support\Carbon::parse($batas)->startOfDay())) {
            return "Tanggal kontrak tidak boleh sebelum {$nama} (".Fungsi::tanggal($batas).').';
        }

        return null;
    }

    /** Halaman form ubah (masih di menu yang sama). */
    public function ubahForm(Request $request, Kontrak $kontrak): View
    {
        $request->merge(['ubah' => $kontrak->no_kontrak]);

        return $this->index($request)->with('halaman', 'form');
    }

    public function ubah(Request $request, Kontrak $kontrak): RedirectResponse
    {
        $sudahDisalurkan = Fungsi::posisi($kontrak, now()->toDateString())['disalurkan'];

        $data = $request->validate([
            'tanggal_kontrak' => ['required', 'date'],
            'mulai_cicil' => ['required', 'date', 'after_or_equal:tanggal_kontrak'],
            'lama_bulan' => ['required', 'integer', 'min:1', 'max:120'],
            'pinjaman' => ['required', 'string', 'max:30'],
            'persen_jasa' => ['required', 'numeric', 'min:0', 'max:100'],
            'jasa_dibayar_awal' => ['nullable', 'string', 'max:30'],
            'tanggal_realisasi' => ['nullable', 'date', 'before_or_equal:today'],
            'no_briva' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::in(self::STATUS)],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], ['mulai_cicil.after_or_equal' => 'Mulai cicil tidak boleh sebelum tanggal kontrak.']);

        if ($galat = $this->periksaTanggalSurvei($kontrak->id_proposal, $data['tanggal_kontrak'])) {
            return back()->withInput()->withErrors(['tanggal_kontrak' => $galat]);
        }

        $pinjaman = Fungsi::sen($data['pinjaman']);
        $berubah = $pinjaman !== Fungsi::sen($kontrak->pinjaman)
            || (int) $data['lama_bulan'] !== $kontrak->lama_bulan
            || (float) $data['persen_jasa'] !== (float) $kontrak->persen_jasa;

        if ($sudahDisalurkan && $pinjaman !== Fungsi::sen($kontrak->pinjaman)) {
            return back()->withInput()->with('galat', 'Nilai pinjaman tidak bisa diubah karena dana sudah disalurkan. Koreksi lewat Entry Jurnal.');
        }
        // Batas pinjaman hanya diperiksa bila nilainya diubah (data lama di atas batas tetap boleh disimpan)
        if ($pinjaman !== Fungsi::sen($kontrak->pinjaman)) {
            $maks = Fungsi::sen((string) config('tjsl.maks_pinjaman'));
            if ($pinjaman > $maks) {
                return back()->withInput()->withErrors(['pinjaman' => 'Pinjaman paling banyak '.Fungsi::rupiah($maks).'.']);
            }
            $disetujui = $kontrak->id_proposal ? Proposal::query()->whereKey($kontrak->id_proposal)->value('nilai_disetujui') : null;
            if ($disetujui !== null && $pinjaman > Fungsi::sen($disetujui)) {
                return back()->withInput()->withErrors(['pinjaman' => 'Pinjaman tidak boleh melebihi nilai yang disetujui ('.Fungsi::rupiah($disetujui).').']);
            }
        }

        $jasa = $berubah
            ? Fungsi::hitungJasa($pinjaman, (float) $data['persen_jasa'], (int) $data['lama_bulan'])
            : Fungsi::sen($kontrak->jasa);

        $kontrak->update(array_merge($data, [
            'pinjaman' => Fungsi::desimal($pinjaman),
            'jasa' => Fungsi::desimal($jasa),
            'angsuran_bulanan' => Fungsi::desimal(Fungsi::angsuranBulanan($pinjaman, $jasa, (int) $data['lama_bulan'])),
            'jasa_dibayar_awal' => Fungsi::desimal(Fungsi::sen($data['jasa_dibayar_awal'] ?? 0)),
        ]));

        return redirect()->route('kontrak')->with('sukses', "Kontrak {$kontrak->no_kontrak} diperbarui.");
    }
}
