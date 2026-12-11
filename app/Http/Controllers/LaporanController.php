<?php

namespace App\Http\Controllers;

use App\Models\Jurnal;
use App\Models\Penagihan;
use App\Models\Proposal;
use App\Models\Survei;
use App\Support\Fungsi;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu Laporan: Laporan Bulanan/Triwulan (gabungan seperti Laporan Manajemen Program TJSL)
 * dan laporan tunggal Posisi Keuangan, Aktivitas, Arus Kas, Kinerja, CALK, Kolektibilitas.
 * Semua angka dihitung dari jurnal pada saat laporan dibuka.
 */
class LaporanController extends Controller
{
    public const JENIS = [
        'posisi' => 'Laporan Posisi Keuangan',
        'aktivitas' => 'Laporan Aktivitas',
        'arus-kas' => 'Laporan Arus Kas',
        'kinerja' => 'Kinerja',
        'calk' => 'Catatan atas Laporan Keuangan',
        'kolektibilitas' => 'Laporan Kolektibilitas (Tingkat Pengembalian Pinjaman Mitra Binaan)',
    ];

    /** Laporan Manajemen sudah dihapus: halaman /laporan langsung membuka Laporan Posisi Keuangan. */
    public function index(Request $request): \Illuminate\Http\RedirectResponse
    {
        return redirect()->route('laporan.posisi', $request->query());
    }

    public function posisi(Request $request): View|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        return $this->tampilkan($request, 'posisi');
    }

    public function aktivitas(Request $request): View|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        return $this->tampilkan($request, 'aktivitas');
    }

    public function arusKas(Request $request): View|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        return $this->tampilkan($request, 'arus-kas');
    }

    public function kinerja(Request $request): View|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        return $this->tampilkan($request, 'kinerja');
    }

    public function calk(Request $request): View|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        return $this->tampilkan($request, 'calk');
    }

    public function kolektibilitas(Request $request): View|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        return $this->tampilkan($request, 'kolektibilitas');
    }

    private function tampilkan(Request $request, string $jenis): View|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        $data = $request->validate([
            'periode' => ['nullable', Rule::in(['bulan', 'triwulan'])],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'nomor' => ['nullable', 'integer', 'min:1', 'max:12'],
            'provinsi' => ['nullable', Rule::in(array_keys(config('tjsl.wilayah')))],
            'sektor' => ['nullable', Rule::in(config('tjsl.sektor'))],
        ]);

        $periode = $data['periode'] ?? 'bulan';
        $tahun = (int) ($data['tahun'] ?? now()->year);
        $nomor = (int) ($data['nomor'] ?? ($periode === 'triwulan' ? now()->quarter : now()->month));
        $nomor = $periode === 'triwulan' ? min(4, $nomor) : $nomor;
        [$dari, $sampai, $judulPeriode] = Fungsi::periodeLaporan($periode, $tahun, $nomor);

        $isi = ['jenis' => $jenis, 'judul' => self::JENIS[$jenis], 'periode' => $periode, 'tahun' => $tahun, 'nomor' => $nomor,
            'dari' => $dari, 'sampai' => $sampai, 'judulPeriode' => $judulPeriode, 'filter' => $data];

        $perlu = fn (string ...$bagian) => in_array($jenis, $bagian, true);

        if ($perlu('posisi')) {
            $isi['posisi'] = Fungsi::laporanPosisi($sampai);
        }
        if ($perlu('aktivitas')) {
            $isi['aktivitas'] = Fungsi::laporanAktivitas($dari, $sampai);
        }
        if ($perlu('arus-kas')) {
            $isi['arusKas'] = Fungsi::laporanArusKas($dari, $sampai);
        }
        if ($perlu('kinerja')) {
            $isi['kinerja'] = Fungsi::laporanKinerja($sampai);
        }
        if ($perlu('calk')) {
            $isi['calk'] = Fungsi::laporanCalk($sampai);
        }
        if ($perlu('kolektibilitas')) {
            $isi['kolektibilitas'] = $this->tabelKolektibilitas($sampai, $data);
        }

        if ($request->query('unduh') === 'excel') {
            return $this->excel($isi);
        }

        return view('laporan', $isi);
    }

    /** Ekspor laporan ke Excel: satu lembar per laporan, susunan sama dengan tampilan. */
    private function excel(array $isi): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $rp = fn (int $sen) => Fungsi::rp($sen);
        $per = 'Per '.Fungsi::tanggal($isi['sampai'], 'd F Y');
        $kepala = fn (string $judul) => ['TANGGUNG JAWAB SOSIAL LINGKUNGAN (TJSL)', strtoupper($per), strtoupper($judul)];
        $lembar = [];

        if (isset($isi['posisi'])) {
            $d = $isi['posisi'];
            $baris = [['sel' => ['ASET'], 'gaya' => 'kelompok']];
            foreach ([['Aset Lancar', 'aset_lancar'], ['Aset Tetap Bersih', 'aset_tetap'], ['Aset Lain-lain', 'aset_lain']] as [$judul, $kunci]) {
                $baris[] = ['sel' => [$judul], 'gaya' => 'jumlah'];
                foreach ($d[$kunci]['baris'] as $i => $b) {
                    $baris[] = [($i + 1).'  '.$b['nama'], $rp($b['nilai'][0]), $rp($b['nilai'][1])];
                }
                $baris[] = ['sel' => ['Jumlah '.$judul, $rp($d[$kunci]['jumlah'][0]), $rp($d[$kunci]['jumlah'][1])], 'gaya' => 'jumlah'];
            }
            $baris[] = ['sel' => ['JUMLAH ASET', $rp($d['jumlah_aset'][0]), $rp($d['jumlah_aset'][1])], 'gaya' => 'total'];
            $baris[] = ['sel' => ['LIABILITAS DAN ASET NETO'], 'gaya' => 'kelompok'];
            foreach ([['Liabilitas Jangka Pendek', 'liabilitas_pendek'], ['Liabilitas Jangka Panjang', 'liabilitas_panjang']] as [$judul, $kunci]) {
                $baris[] = ['sel' => [$judul], 'gaya' => 'jumlah'];
                foreach ($d[$kunci]['baris'] as $i => $b) {
                    $baris[] = [($i + 1).'  '.$b['nama'], $rp($b['nilai'][0]), $rp($b['nilai'][1])];
                }
            }
            $baris[] = ['sel' => ['JUMLAH LIABILITAS', $rp($d['jumlah_liabilitas'][0]), $rp($d['jumlah_liabilitas'][1])], 'gaya' => 'jumlah'];
            $baris[] = ['sel' => ['ASET NETO'], 'gaya' => 'jumlah'];
            foreach ($d['aset_neto']['baris'] as $i => $b) {
                $baris[] = [($i + 1).'  '.$b['nama'], $rp($b['nilai'][0]), $rp($b['nilai'][1])];
            }
            $baris[] = ['sel' => ['JUMLAH ASET NETO', $rp($d['aset_neto']['jumlah'][0]), $rp($d['aset_neto']['jumlah'][1])], 'gaya' => 'jumlah'];
            $baris[] = ['sel' => ['JUMLAH LIABILITAS DAN ASET NETO', $rp($d['jumlah_pasiva'][0]), $rp($d['jumlah_pasiva'][1])], 'gaya' => 'total'];
            $lembar[] = ['nama' => 'Posisi Keuangan', 'judul' => $kepala('Laporan Posisi Keuangan'),
                'kolom' => ['URAIAN', Fungsi::tanggal($d['kolom'][0], 'd M Y'), Fungsi::tanggal($d['kolom'][1], 'd M Y')], 'baris' => $baris, 'lebar' => [55, 20, 20]];
        }

        $kolom3 = fn (array $kolom) => ['URAIAN', ($isi['periode'] === 'triwulan' ? 'Triwulan ' : 'Bln ').Fungsi::tanggal($kolom[0][1], 'M Y'),
            'SD '.Fungsi::tanggal($kolom[1][1], 'M Y'), '31 Des '.\Illuminate\Support\Carbon::parse($kolom[2][1])->year];
        $tiga = fn (array $nilai) => array_map($rp, $nilai);

        if (isset($isi['aktivitas'])) {
            $d = $isi['aktivitas'];
            $baris = [
                ['sel' => array_merge(['ASET NETO AWAL TAHUN'], $tiga($d['aset_neto_awal'])), 'gaya' => 'jumlah'],
                ['sel' => array_merge(['ASET NETO AKHIR TAHUN'], $tiga($d['aset_neto_akhir'])), 'gaya' => 'jumlah'],
                ['sel' => array_merge(['KENAIKAN/(PENURUNAN) ASET NETO'], $tiga($d['kenaikan'])), 'gaya' => 'total'],
                ['sel' => ['PERUBAHAN ASET NETO TIDAK TERIKAT'], 'gaya' => 'kelompok'],
                ['sel' => ['PENDAPATAN'], 'gaya' => 'jumlah'],
            ];
            foreach ($d['pendapatan'] as $i => $b) {
                $baris[] = array_merge([($i + 1).'  '.$b['nama']], $tiga($b['nilai']));
            }
            $baris[] = ['sel' => array_merge(['JUMLAH PENDAPATAN'], $tiga($d['jumlah_pendapatan'])), 'gaya' => 'jumlah'];
            $baris[] = ['sel' => ['BEBAN'], 'gaya' => 'jumlah'];
            foreach ($d['beban'] as $i => $b) {
                $baris[] = array_merge([($i + 1).'  '.$b['nama']], $tiga($b['nilai']));
            }
            $baris[] = ['sel' => array_merge(['JUMLAH BEBAN'], $tiga($d['jumlah_beban'])), 'gaya' => 'jumlah'];
            if (array_filter($d['dana_langsung'])) {
                $baris[] = array_merge(['Penambahan/(pengurangan) dana program langsung'], $tiga($d['dana_langsung']));
            }
            $baris[] = ['sel' => array_merge(['KENAIKAN/(PENURUNAN) ASET NETO TIDAK TERIKAT'], $tiga($d['kenaikan_tidak_terikat'])), 'gaya' => 'total'];
            $baris[] = ['sel' => ['KENAIKAN/(PENURUNAN) ASET NETO TERIKAT TEMPORER', 0, 0, 0], 'gaya' => 'jumlah'];
            $baris[] = ['sel' => ['KENAIKAN/(PENURUNAN) ASET NETO TERIKAT PERMANEN', 0, 0, 0], 'gaya' => 'jumlah'];
            $lembar[] = ['nama' => 'Aktivitas', 'judul' => $kepala('Laporan Aktivitas'), 'kolom' => $kolom3($d['kolom']), 'baris' => $baris, 'lebar' => [55, 18, 18, 18]];
        }

        if (isset($isi['arusKas'])) {
            $d = $isi['arusKas'];
            $h = $d['hasil'];
            $sel3 = fn (callable $ambil) => [$rp($ambil($h[0])), $rp($ambil($h[1])), $rp($ambil($h[2]))];
            $baris = [
                ['sel' => array_merge(['KAS DAN SETARA KAS PADA AWAL PERIODE'], $sel3(fn ($x) => $x['kas_awal'])), 'gaya' => 'jumlah'],
                ['sel' => array_merge(['KAS DAN SETARA KAS PADA AKHIR PERIODE'], $sel3(fn ($x) => $x['kas_akhir'])), 'gaya' => 'jumlah'],
                ['sel' => ['I. AKTIVITAS OPERASI'], 'gaya' => 'kelompok'],
                ['sel' => ['KAS DITERIMA DARI'], 'gaya' => 'jumlah'],
            ];
            foreach ($d['susunan']['terima'] as $i => $label) {
                $baris[] = array_merge([($i + 1).'  '.$label], $sel3(fn ($x) => $x['nilai']['terima'][$label]));
            }
            $baris[] = ['sel' => ['KAS DIKELUARKAN UNTUK'], 'gaya' => 'jumlah'];
            foreach ($d['susunan']['keluar'] as $i => $label) {
                $baris[] = array_merge([($i + 1).'  '.$label], $sel3(fn ($x) => $x['nilai']['keluar'][$label]));
            }
            $baris[] = ['sel' => array_merge(['KAS NETO DITERIMA (DIGUNAKAN) UNTUK AKTIVITAS OPERASI'], $sel3(fn ($x) => $x['operasi'])), 'gaya' => 'jumlah'];
            $baris[] = ['sel' => ['II. AKTIVITAS INVESTASI'], 'gaya' => 'kelompok'];
            $baris[] = array_merge(['1  Pembelian Aktiva Tetap'], $sel3(fn ($x) => $x['nilai']['investasi']['Pembelian Aktiva Tetap']));
            $baris[] = ['sel' => array_merge(['KAS NETO DITERIMA (DIGUNAKAN) UNTUK AKTIVITAS INVESTASI'], $sel3(fn ($x) => $x['investasi'])), 'gaya' => 'jumlah'];
            if (collect($h)->contains(fn ($x) => $x['pendanaan'] !== 0)) {
                $baris[] = ['sel' => array_merge(['III. AKTIVITAS PENDANAAN'], $sel3(fn ($x) => $x['pendanaan'])), 'gaya' => 'jumlah'];
            }
            $baris[] = ['sel' => array_merge(['KENAIKAN (PENURUNAN) NETO DALAM KAS/SETARA KAS'], $sel3(fn ($x) => $x['kenaikan'])), 'gaya' => 'total'];
            $lembar[] = ['nama' => 'Arus Kas', 'judul' => $kepala('Laporan Arus Kas'), 'kolom' => $kolom3($d['kolom']), 'baris' => $baris, 'lebar' => [58, 18, 18, 18]];
        }

        if (isset($isi['kinerja'])) {
            $d = $isi['kinerja'];
            $baris = [['sel' => ['1. Tingkat Pengembalian Pinjaman Mitra Binaan'], 'gaya' => 'kelompok'], ['sel' => ['Kolektibilitas', 'Saldo', 'Bobot (%)', 'Timbang'], 'gaya' => 'jumlah']];
            foreach ($d['kolektibilitas'] as $b) {
                $baris[] = [$b['nama'], $rp($b['saldo']), $b['bobot'], $rp($b['timbang'])];
            }
            $baris[] = ['sel' => ['Total', $rp($d['total_saldo']), null, $rp($d['total_timbang'])], 'gaya' => 'total'];
            $baris[] = ['Kolektibilitas (%)', $d['persen_kolektibilitas'], 'Skor', $d['skor_kolektibilitas']];
            $baris[] = [''];
            $baris[] = ['sel' => ['2. Efektivitas Penyaluran Dana'], 'gaya' => 'kelompok'];
            $baris[] = ['sel' => ['Dana Tersedia'], 'gaya' => 'jumlah'];
            foreach ($d['tersedia'] as $i => [$label, $nilai]) {
                $baris[] = [($i + 1).'  '.$label, $rp($nilai)];
            }
            $baris[] = ['sel' => ['Jumlah Dana Tersedia', $rp($d['jumlah_tersedia'])], 'gaya' => 'jumlah'];
            $baris[] = ['sel' => ['Dana Yang Disalurkan'], 'gaya' => 'jumlah'];
            foreach ($d['disalurkan'] as $i => [$label, $nilai]) {
                $baris[] = [($i + 1).'  '.$label, $rp($nilai)];
            }
            $baris[] = ['sel' => ['Jumlah Dana Yang Disalurkan', $rp($d['jumlah_disalurkan'])], 'gaya' => 'jumlah'];
            $baris[] = ['Efektivitas (%)', $d['persen_efektivitas'], 'Skor', $d['skor_efektivitas']];
            $lembar[] = ['nama' => 'Kinerja', 'judul' => $kepala('Kinerja'), 'baris' => $baris, 'lebar' => [48, 20, 12, 20],
                'format' => ['B1:B200' => '#,##0.##']];
        }

        if (isset($isi['calk'])) {
            $d = $isi['calk'];
            $baris = [];
            foreach ([...$d['pos'], ...$d['hasil_usaha']] as $pos) {
                $baris[] = ['sel' => [$pos['judul'], $rp($pos['total'][0]), $rp($pos['total'][1])], 'gaya' => 'jumlah'];
                foreach ($pos['rincian'] as [$nama, $nilai]) {
                    $baris[] = ['   '.$nama, $rp($nilai[0]), $rp($nilai[1])];
                }
            }
            $lembar[] = ['nama' => 'CALK', 'judul' => $kepala('Catatan atas Laporan Keuangan'),
                'kolom' => ['URAIAN', Fungsi::tanggal($d['kolom'][0], 'd M Y'), Fungsi::tanggal($d['kolom'][1], 'd M Y')], 'baris' => $baris, 'lebar' => [55, 20, 20]];
        }

        if (isset($isi['kolektibilitas'])) {
            $kolom = ['pinjaman_pokok', 'pinjaman_jasa', 'pinjaman_jumlah', 'angsuran_pokok', 'angsuran_jasa', 'angsuran_jumlah', 'saldo_pokok', 'saldo_jasa', 'saldo_jumlah'];
            $baris = [];
            $no = 0;
            foreach ($isi['kolektibilitas']['kelompok'] as $kategori => $perSektor) {
                $baris[] = ['sel' => [$kategori], 'gaya' => 'kelompok'];
                foreach ($perSektor as $sektor => $daftar) {
                    $baris[] = ['sel' => ['', 'Sektor '.$sektor], 'gaya' => 'jumlah'];
                    foreach ($daftar as $b) {
                        [$k, $p] = [$b['kontrak'], $b['posisi']];
                        $baris[] = array_merge([++$no, $k->no_kontrak, $k->nama_mitra, $k->kabupaten, $k->tanggal_kontrak->year, $k->mulai_cicil->format('d/m/Y')],
                            array_map(fn ($kol) => $rp($p[$kol]), $kolom), [$p['telat']]);
                    }
                }
                $sub = collect($perSektor)->flatten(1);
                $baris[] = ['sel' => array_merge([$sub->count(), 'JUMLAH '.$kategori, '', '', '', ''], array_map(fn ($kol) => $rp($sub->sum("posisi.{$kol}")), $kolom), ['']), 'gaya' => 'jumlah'];
            }
            $baris[] = ['sel' => array_merge([$isi['kolektibilitas']['jumlah'], 'TOTAL', '', '', '', ''], array_map(fn ($kol) => $rp($isi['kolektibilitas']['total'][$kol]), $kolom), ['']), 'gaya' => 'total'];
            $lembar[] = ['nama' => 'Kolektibilitas', 'judul' => ['Tingkat Pengembalian Pinjaman Mitra Binaan', 'Per '.Fungsi::tanggal($isi['sampai'], 'd/m/Y')],
                'kolom' => ['No', 'NK', 'Nama', 'Lokasi', 'Thn', 'M_Cicil', 'Pinjaman Pokok', 'Pinjaman Jasa', 'Pinjaman Jumlah', 'Angsuran Pokok', 'Angsuran Jasa', 'Angsuran Jumlah', 'Saldo Pokok', 'Saldo Jasa', 'Saldo Jumlah', 'Telat'],
                'baris' => $baris];
        }

        return Fungsi::excel($isi['judul'].' '.$isi['judulPeriode'], $lembar);
    }

    /** Tabel Tingkat Pengembalian Pinjaman: kolektibilitas -> sektor -> kontrak. */
    private function tabelKolektibilitas(string $sampai, array $filter): array
    {
        $daftar = Fungsi::daftarPosisi($sampai, $filter)->filter(fn ($b) => $b['posisi']['disalurkan'] && ! $b['posisi']['lunas']);

        return [
            'kelompok' => collect(array_keys(config('tjsl.kolektibilitas')))
                ->mapWithKeys(fn ($k) => [$k => $daftar->filter(fn ($b) => $b['posisi']['kolektibilitas'] === $k)->groupBy(fn ($b) => $b['kontrak']->sektor)->sortKeys()])
                ->filter(fn ($g) => $g->isNotEmpty()),
            'jumlah' => $daftar->count(),
            'total' => collect(['pinjaman_pokok', 'pinjaman_jasa', 'pinjaman_jumlah', 'angsuran_pokok', 'angsuran_jasa', 'angsuran_jumlah', 'saldo_pokok', 'saldo_jasa', 'saldo_jumlah'])
                ->mapWithKeys(fn ($k) => [$k => $daftar->sum("posisi.{$k}")])->all(),
        ];
    }

    /**
     * Aktivitas program per lokasi: proposal (baru/lanjutan), survei, penyaluran, dan penagihan,
     * untuk periode berjalan dan sejak awal tahun.
     */
    private function kegiatan(string $dari, string $sampai): array
    {
        $awalTahun = Carbon::parse($sampai)->startOfYear()->toDateString();
        $lokasi = fn ($p) => $p->provinsi.'|'.$p->kabupaten;

        $proposal = Proposal::query()->whereBetween('tanggal', [$awalTahun, $sampai])->get();
        $tabelProposal = $proposal->groupBy($lokasi)->sortKeys()->map(fn ($g) => [
            'periode_baru' => $g->filter(fn ($p) => $p->jenis === 'Baru' && $p->tanggal->toDateString() >= $dari)->count(),
            'periode_lanjutan' => $g->filter(fn ($p) => $p->jenis === 'Lanjutan' && $p->tanggal->toDateString() >= $dari)->count(),
            'sd_baru' => $g->where('jenis', 'Baru')->count(),
            'sd_lanjutan' => $g->where('jenis', 'Lanjutan')->count(),
        ]);

        $survei = Survei::query()->with('proposal')->whereBetween('tanggal', [$awalTahun, $sampai])->get();
        $tabelSurvei = $survei->groupBy(fn ($s) => $lokasi($s->proposal))->sortKeys()->map(fn ($g) => [
            'periode' => $g->filter(fn ($s) => $s->tanggal->toDateString() >= $dari)->count(),
            'sd' => $g->count(),
        ]);

        $penyaluran = Jurnal::query()->where('jenis', 'Penyaluran')->whereBetween('tanggal', [$awalTahun, $sampai])->with(['kontrak', 'detail'])->get();
        $tabelPenyaluran = $penyaluran->groupBy(fn ($j) => $lokasi($j->kontrak))->sortKeys()->map(fn ($g) => [
            'periode' => $g->filter(fn ($j) => $j->tanggal->toDateString() >= $dari)->count(),
            'sd' => $g->count(),
            'nilai_sd' => $g->sum(fn ($j) => $j->detail->sum(fn ($d) => Fungsi::sen($d->debet))),
        ]);

        $penagihan = Penagihan::query()->whereBetween('tanggal', [$awalTahun, $sampai])->get();
        $tabelPenagihan = collect(\App\Models\Penagihan::CARA)->mapWithKeys(fn ($c) => [$c => [
            'periode' => $penagihan->where('cara', $c)->filter(fn ($p) => $p->tanggal->toDateString() >= $dari)->unique('no_kontrak')->count(),
            'sd' => $penagihan->where('cara', $c)->unique('no_kontrak')->count(),
        ]]);

        return [
            'proposal' => $tabelProposal, 'jumlah_proposal' => $proposal->count(),
            'survei' => $tabelSurvei, 'jumlah_survei' => $survei->count(),
            'penyaluran' => $tabelPenyaluran, 'jumlah_penyaluran' => $penyaluran->count(),
            'nilai_penyaluran' => $tabelPenyaluran->sum('nilai_sd'),
            'penagihan' => $tabelPenagihan,
        ];
    }
}
