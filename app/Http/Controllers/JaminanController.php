<?php

namespace App\Http\Controllers;

use App\Models\Jaminan;
use App\Models\Kontrak;
use App\Support\Fungsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menu Jaminan: penerimaan dan pengembalian dokumen jaminan per kontrak.
 * Jaminan hanya boleh dikembalikan bila kontrak sudah lunas.
 */
class JaminanController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:Disimpan,Dikembalikan'],
        ]);

        $daftarJaminan = Jaminan::query()->with('kontrak')
            ->when($filter['cari'] ?? null, fn ($q, $v) => $q->whereHas('kontrak', fn ($k) => $k->cari($v)))
            ->when(($filter['status'] ?? null) === 'Disimpan', fn ($q) => $q->whereNull('tanggal_kembali'))
            ->when(($filter['status'] ?? null) === 'Dikembalikan', fn ($q) => $q->whereNotNull('tanggal_kembali'))
            ->orderByDesc('tanggal_terima')
            ->paginate(25)->withQueryString();

        // Pilihan kontrak: kontrak aktif yang BELUM punya jaminan (agar daftar tidak menumpuk).
        // Jaminan tambahan untuk kontrak yang sama ditambahkan lewat tautan "Tambah jaminan lain" (?kontrak=...).
        $tambahan = $request->string('kontrak')->toString();
        $pilihanKontrak = Kontrak::query()->where('status', 'Aktif')
            ->where(fn ($q) => $q->doesntHave('jaminan')->when($tambahan !== '', fn ($w) => $w->orWhere('no_kontrak', $tambahan)))
            ->orderBy('no_kontrak')->get(['no_kontrak', 'nama_mitra']);

        return view('jaminan', [
            'daftarJaminan' => $daftarJaminan,
            'filter' => $filter,
            'pilihanKontrak' => $pilihanKontrak,
        ]);
    }

    /** Halaman form input (masih di menu yang sama). */
    public function tambah(Request $request): View
    {
        return $this->index($request)->with('halaman', 'form');
    }

    /** Form ubah jaminan (tanpa hapus). */
    public function ubahForm(Request $request, Jaminan $jaminan): View
    {
        return $this->index($request)->with(['halaman' => 'form', 'ubah' => $jaminan->load('kontrak')]);
    }

    private function aturan(): array
    {
        return [
            'jenis' => ['required', 'string', 'max:50'],
            'tempat_simpan' => ['nullable', 'string', 'max:255'],
            'alamat_jaminan' => ['nullable', 'string', 'max:255'],
            'tanggal_terima' => ['required', 'date', 'before_or_equal:today'],
            'tanggal_kembali' => ['nullable', 'date', 'before_or_equal:today', 'after_or_equal:tanggal_terima'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    private const PESAN = [
        'tanggal_terima.before_or_equal' => 'Tanggal masuk tidak boleh melewati hari ini.',
        'tanggal_kembali.after_or_equal' => 'Tanggal pengambilan tidak boleh sebelum tanggal masuk.',
        'tanggal_kembali.before_or_equal' => 'Tanggal pengambilan tidak boleh melewati hari ini.',
    ];

    /** Jaminan baru boleh diambil (dikembalikan) bila kontrak sudah lunas. */
    private function cekPengambilan(Kontrak $kontrak, ?string $tanggalKembali): ?string
    {
        if (! $tanggalKembali) {
            return null;
        }
        $posisi = Fungsi::posisi($kontrak, now()->toDateString());

        return $posisi['lunas'] ? null : "Jaminan belum bisa diambil: kontrak {$kontrak->no_kontrak} masih bersaldo ".Fungsi::rupiah($posisi['saldo_jumlah']).'.';
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate(array_merge(['no_kontrak' => ['required', 'exists:kontrak,no_kontrak']], $this->aturan()), self::PESAN);
        if ($galat = $this->cekPengambilan(Kontrak::find($data['no_kontrak']), $data['tanggal_kembali'] ?? null)) {
            return back()->withInput()->withErrors(['tanggal_kembali' => $galat]);
        }

        Jaminan::create($data);

        return redirect()->route('jaminan')->with('sukses', "Jaminan {$data['jenis']} untuk kontrak {$data['no_kontrak']} berhasil dibuat.")
            ->with('langkah', [['Tambah jaminan lain untuk kontrak ini', route('jaminan.tambah', ['kontrak' => $data['no_kontrak']])]]);
    }

    public function ubah(Request $request, Jaminan $jaminan): RedirectResponse
    {
        $data = $request->validate($this->aturan(), self::PESAN);
        if ($galat = $this->cekPengambilan($jaminan->kontrak, $data['tanggal_kembali'] ?? null)) {
            return back()->withInput()->withErrors(['tanggal_kembali' => $galat]);
        }

        $jaminan->update($data);

        return redirect()->route('jaminan')->with('sukses', "Jaminan {$jaminan->jenis} kontrak {$jaminan->no_kontrak} diperbarui.");
    }

    public function kembalikan(Request $request, Jaminan $jaminan): RedirectResponse
    {
        $data = $request->validate(['tanggal_kembali' => ['required', 'date', 'before_or_equal:today']]);

        $posisi = Fungsi::posisi($jaminan->kontrak, now()->toDateString());
        if (! $posisi['lunas']) {
            return back()->with('galat', "Jaminan belum bisa diambil: kontrak {$jaminan->no_kontrak} masih bersaldo ".Fungsi::rupiah($posisi['saldo_jumlah']).'.');
        }

        $jaminan->update($data);

        return back()->with('sukses', "Jaminan kontrak {$jaminan->no_kontrak} dicatat sudah diambil (dikembalikan).");
    }

    /** Detail satu jaminan beserta kontrak dan jaminan lain pada kontrak yang sama. */
    public function lihat(Jaminan $jaminan): View
    {
        $jaminan->load('kontrak.jaminan');

        return view('jaminan-lihat', ['j' => $jaminan, 'k' => $jaminan->kontrak]);
    }
}
