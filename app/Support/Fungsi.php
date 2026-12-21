<?php

namespace App\Support;

use App\Models\Akun;
use App\Models\JejakAudit;
use App\Models\Jurnal;
use App\Models\Konfirmasi;
use App\Models\Kontrak;
use App\Models\Penyaluran;
use App\Models\Penyisihan;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Semua fungsi bersama SI TJSL: uang, jadwal angsuran, kartu piutang, kolektibilitas,
 * pembagian cicilan, jurnal, buku besar, neraca saldo, dan menu.
 *
 * Uang dihitung dalam satuan sen (bilangan bulat) supaya tidak ada selisih pembulatan.
 */
class Fungsi
{
    /* =========================================================
     |  UANG
     * ========================================================= */

    /** Ubah angka (mis. "1.500.000", "1500000.00", "1.500.000,50") menjadi sen. */
    public static function sen(mixed $nilai): int
    {
        if ($nilai === null || $nilai === '') {
            return 0;
        }
        if (is_int($nilai)) {
            return $nilai * 100;
        }
        if (is_float($nilai)) {
            return (int) round($nilai * 100);
        }

        $teks = str_replace(['Rp', 'rp', ' '], '', trim((string) $nilai));
        $negatif = str_starts_with($teks, '-');
        $teks = ltrim($teks, '-');

        if (str_contains($teks, ',')) {
            $teks = str_replace('.', '', $teks);
            $teks = str_replace(',', '.', $teks);
        } elseif (! preg_match('/^\d+(\.\d{1,2})?$/', $teks)) {
            $teks = str_replace('.', '', $teks);
        }

        if (! preg_match('/^\d+(\.\d+)?$/', $teks)) {
            throw ValidationException::withMessages(['jumlah' => "Angka \"{$nilai}\" tidak valid."]);
        }

        [$bulat, $pecahan] = array_pad(explode('.', $teks, 2), 2, '');
        $pecahan = str_pad(substr($pecahan, 0, 2), 2, '0');
        $hasil = ((int) $bulat) * 100 + (int) $pecahan;

        return $negatif ? -$hasil : $hasil;
    }

    /** Sen ke teks desimal untuk disimpan di database, mis. 150000000 -> "1500000.00". */
    public static function desimal(int $sen): string
    {
        $mutlak = abs($sen);
        $teks = intdiv($mutlak, 100).'.'.str_pad((string) ($mutlak % 100), 2, '0', STR_PAD_LEFT);

        return $sen < 0 ? '-'.$teks : $teks;
    }

    /** Format tampilan tanpa "Rp", mis. 1.500.000 (sen ikut tampil bila ada). */
    public static function angka(mixed $nilai): string
    {
        $sen = is_int($nilai) ? $nilai : self::sen($nilai);
        $mutlak = abs($sen);
        $teks = number_format(intdiv($mutlak, 100), 0, ',', '.');
        if ($mutlak % 100 !== 0) {
            $teks .= ','.str_pad((string) ($mutlak % 100), 2, '0', STR_PAD_LEFT);
        }

        return $sen < 0 ? '-'.$teks : $teks;
    }

    public static function rupiah(mixed $nilai): string
    {
        $teks = self::angka($nilai);

        return str_starts_with($teks, '-') ? '-Rp'.substr($teks, 1) : 'Rp'.$teks;
    }

    public static function tanggal(mixed $tanggal, string $format = 'd M Y'): string
    {
        return $tanggal ? Carbon::parse($tanggal)->locale('id')->translatedFormat($format) : '–';
    }

    /* =========================================================
     |  KONTRAK DAN JADWAL ANGSURAN
     * ========================================================= */

    /**
     * Jasa administrasi total (sen) sesuai PER-1/MBU/03/2023 Pasal 22 ayat (2):
     * persen = tingkat jasa EFEKTIF per tahun (ketentuan: 3%). Jasa dihitung seperti pinjaman
     * efektif (anuitas, jasa dari sisa pokok tiap bulan), lalu totalnya dibagi rata per bulan
     * = "suku bunga flat (tetap) yang setara dengan 3% efektif per tahun". Dibulatkan ke rupiah.
     */
    public static function hitungJasa(int $pinjaman, float $persenTahun, int $lamaBulan): int
    {
        $n = max(1, $lamaBulan);
        $r = $persenTahun / 100 / 12;
        if ($r <= 0 || $pinjaman <= 0) {
            return 0;
        }
        $angsuran = $pinjaman * $r / (1 - (1 + $r) ** -$n);
        $jasa = $angsuran * $n - $pinjaman;

        return (int) (round($jasa / 100) * 100);
    }

    /**
     * Jadwal angsuran: pokok dan jasa dibagi rata per bulan (dibulatkan ke bawah per rupiah),
     * angsuran terakhir menampung sisa pembulatan.
     *
     * @return array<int, array{ke:int, jatuh_tempo:Carbon, pokok:int, jasa:int}>
     */
    public static function jadwal(Kontrak $kontrak): array
    {
        $lama = max(1, (int) $kontrak->lama_bulan);
        $pinjaman = self::sen($kontrak->pinjaman);
        $jasa = self::sen($kontrak->jasa);
        $pokokBulanan = intdiv(intdiv($pinjaman, $lama), 100) * 100;
        $jasaBulanan = intdiv(intdiv($jasa, $lama), 100) * 100;

        $jadwal = [];
        for ($ke = 1; $ke <= $lama; $ke++) {
            $terakhir = $ke === $lama;
            $jadwal[] = [
                'ke' => $ke,
                'jatuh_tempo' => Carbon::parse($kontrak->mulai_cicil)->addMonthsNoOverflow($ke - 1),
                'pokok' => $terakhir ? $pinjaman - $pokokBulanan * ($lama - 1) : $pokokBulanan,
                'jasa' => $terakhir ? $jasa - $jasaBulanan * ($lama - 1) : $jasaBulanan,
            ];
        }

        return $jadwal;
    }

    /** Angsuran per bulan (sen) untuk disimpan di kontrak. */
    public static function angsuranBulanan(int $pinjaman, int $jasa, int $lamaBulan): int
    {
        $lama = max(1, $lamaBulan);

        return intdiv(intdiv($pinjaman, $lama), 100) * 100 + intdiv(intdiv($jasa, $lama), 100) * 100;
    }

    /* =========================================================
     |  KARTU PIUTANG DAN KOLEKTIBILITAS (dihitung dari jurnal)
     * ========================================================= */

    /**
     * Mutasi jurnal per kontrak s.d. tanggal (sen):
     * piutang = debet - kredit akun piutang + piutang bermasalah,
     * jasa = kredit - debet akun pendapatan jasa, lebih = kredit - debet akun kelebihan bayar.
     *
     * @param  array<int, string>|null  $nomorKontrak
     * @return array<string, array{piutang:int, jasa:int, lebih:int, disalurkan:bool}>
     */
    public static function mutasiKontrak(string $tanggal, ?array $nomorKontrak = null): array
    {
        $akun = config('tjsl.akun');
        $akunPiutang = [$akun['piutang'], $akun['piutang_bermasalah']];

        $baris = DB::table('jurnal_detail')
            ->join('jurnal', 'jurnal.id', '=', 'jurnal_detail.id_jurnal')
            ->whereNotNull('jurnal.no_kontrak')
            ->where('jurnal.tanggal', '<=', $tanggal)
            ->whereIn('jurnal_detail.kode_akun', [...$akunPiutang, $akun['pendapatan_jasa'], $akun['lebih_bayar']])
            ->when($nomorKontrak !== null, fn ($q) => $q->whereIn('jurnal.no_kontrak', $nomorKontrak))
            ->groupBy('jurnal.no_kontrak', 'jurnal_detail.kode_akun')
            ->select('jurnal.no_kontrak', 'jurnal_detail.kode_akun',
                DB::raw('SUM(jurnal_detail.debet) as debet'), DB::raw('SUM(jurnal_detail.kredit) as kredit'))
            ->get();

        $hasil = [];
        foreach ($baris as $b) {
            $data = $hasil[$b->no_kontrak] ?? ['piutang' => 0, 'jasa' => 0, 'lebih' => 0, 'disalurkan' => false];
            $debet = self::sen($b->debet);
            $kredit = self::sen($b->kredit);

            if (in_array($b->kode_akun, $akunPiutang, true)) {
                $data['piutang'] += $debet - $kredit;
                $data['disalurkan'] = $data['disalurkan'] || $debet > 0;
            } elseif ($b->kode_akun === $akun['pendapatan_jasa']) {
                $data['jasa'] += $kredit - $debet;
            } else {
                $data['lebih'] += $kredit - $debet;
            }
            $hasil[$b->no_kontrak] = $data;
        }

        return $hasil;
    }

    /**
     * Posisi satu kontrak pada tanggal tertentu (semua nilai dalam sen).
     *
     * @param  array{piutang:int, jasa:int, lebih:int, disalurkan:bool}|null  $mutasi
     * @return array<string, mixed>
     */
    public static function posisi(Kontrak $kontrak, string $tanggal, ?array $mutasi = null): array
    {
        $mutasi ??= self::mutasiKontrak($tanggal, [$kontrak->no_kontrak])[$kontrak->no_kontrak]
            ?? ['piutang' => 0, 'jasa' => 0, 'lebih' => 0, 'disalurkan' => false];

        $pinjaman = self::sen($kontrak->pinjaman);
        $jasa = self::sen($kontrak->jasa);
        $disalurkan = $mutasi['disalurkan'];

        $saldoPokok = $disalurkan ? $mutasi['piutang'] : 0;
        $angsuranPokok = $disalurkan ? $pinjaman - $saldoPokok : 0;
        $angsuranJasa = $disalurkan ? self::sen($kontrak->jasa_dibayar_awal) + $mutasi['jasa'] : 0;
        $saldoJasa = $disalurkan ? max(0, $jasa - $angsuranJasa) : 0;
        $dibayar = $angsuranPokok + $angsuranJasa;

        $kewajiban = 0;
        $bulanTunggak = 0;
        $telat = 0;
        $kumulatif = 0;
        $hariIni = Carbon::parse($tanggal);
        $lunas = $disalurkan && $saldoPokok <= 0 && $saldoJasa <= 0;

        if ($disalurkan && ! $lunas) {
            foreach (self::jadwal($kontrak) as $angsuran) {
                $kumulatif += $angsuran['pokok'] + $angsuran['jasa'];
                $jatuhTempo = $angsuran['jatuh_tempo'];
                if ($jatuhTempo->lte($hariIni)) {
                    $kewajiban = $kumulatif;
                    if ($kumulatif > $dibayar) {
                        $bulanTunggak++;
                    }
                }
                if ($telat === 0 && $kumulatif > $dibayar && $jatuhTempo->lt($hariIni)) {
                    $telat = (int) $jatuhTempo->diffInDays($hariIni);
                }
            }
        }

        $kolektibilitas = match (true) {
            ! $disalurkan => 'Belum Disalurkan',
            $lunas => 'Lunas',
            default => self::kolektibilitas($telat),
        };

        return [
            'pinjaman_pokok' => $pinjaman,
            'pinjaman_jasa' => $jasa,
            'pinjaman_jumlah' => $pinjaman + $jasa,
            'angsuran_pokok' => $angsuranPokok,
            'angsuran_jasa' => $angsuranJasa,
            'angsuran_jumlah' => $dibayar,
            'saldo_pokok' => $saldoPokok,
            'saldo_jasa' => $saldoJasa,
            'saldo_jumlah' => $saldoPokok + $saldoJasa,
            'kewajiban' => $kewajiban,
            'tunggakan' => max(0, $kewajiban - $dibayar),
            'bulan_tunggak' => $bulanTunggak,
            'telat' => $telat,
            'kolektibilitas' => $kolektibilitas,
            'lebih_bayar' => $mutasi['lebih'],
            'disalurkan' => $disalurkan,
            'lunas' => $lunas,
        ];
    }

    /**
     * Isi kartu piutang satu kontrak: posisi, jadwal dengan status per angsuran,
     * riwayat transaksi dari jurnal, angsuran berikutnya, dan progres pelunasan.
     *
     * @return array<string, mixed>
     */
    public static function kartuPiutang(Kontrak $kontrak, string $tanggal): array
    {
        $posisi = self::posisi($kontrak, $tanggal);
        $akun = config('tjsl.akun');
        $akunPiutang = [$akun['piutang'], $akun['piutang_bermasalah']];
        $hariIni = Carbon::parse($tanggal);

        $sisaBayar = $posisi['angsuran_jumlah'];
        $berikutnya = null;
        $lunasKe = 0;
        $jadwal = [];
        foreach (self::jadwal($kontrak) as $a) {
            $tagihan = $a['pokok'] + $a['jasa'];
            $terbayar = min($sisaBayar, $tagihan);
            $sisaBayar -= $terbayar;
            $status = match (true) {
                $terbayar >= $tagihan => 'Lunas',
                $a['jatuh_tempo']->lt($hariIni) => $terbayar > 0 ? 'Sebagian' : 'Tertunggak',
                $berikutnya === null => 'Jatuh tempo berikutnya',
                default => 'Belum jatuh tempo',
            };
            if ($status === 'Lunas') {
                $lunasKe = $a['ke'];
            }
            if ($berikutnya === null && $status !== 'Lunas' && $posisi['disalurkan']) {
                $berikutnya = $a + ['sisa' => $tagihan - $terbayar];
            }
            $jadwal[] = $a + ['terbayar' => $terbayar, 'status' => $posisi['disalurkan'] ? $status : 'Belum disalurkan'];
        }

        $saldoPokok = 0;
        $saldoJasa = self::sen($kontrak->jasa) - self::sen($kontrak->jasa_dibayar_awal);
        $riwayat = Jurnal::query()->where('no_kontrak', $kontrak->no_kontrak)->where('tanggal', '<=', $tanggal)
            ->with('detail')->orderBy('tanggal')->orderBy('id')->get()
            ->map(function (Jurnal $j) use ($akunPiutang, $akun, &$saldoPokok, &$saldoJasa) {
                $piutang = $j->detail->whereIn('kode_akun', $akunPiutang);
                // Jurnal cicilan (termasuk pembalik koreksi) hanya mengurangi/menambah pembayaran, bukan pinjaman baru
                $cicilan = $j->jenis === 'Angsuran';
                $tambahPokok = $cicilan ? 0 : $piutang->sum(fn ($d) => self::sen($d->debet));
                $bayarPokok = $cicilan ? $piutang->sum(fn ($d) => self::sen($d->kredit) - self::sen($d->debet)) : $piutang->sum(fn ($d) => self::sen($d->kredit));
                $bayarJasa = $j->detail->where('kode_akun', $akun['pendapatan_jasa'])->sum(fn ($d) => self::sen($d->kredit) - self::sen($d->debet));
                $lebih = $j->detail->where('kode_akun', $akun['lebih_bayar'])->sum(fn ($d) => self::sen($d->kredit) - self::sen($d->debet));
                $saldoPokok += $tambahPokok - $bayarPokok;
                $saldoJasa -= $bayarJasa;
                $rekening = $cicilan
                    ? $j->detail->first(fn ($d) => in_array($d->kode_akun, [$akun['kas'], $akun['bank_mandiri'], $akun['bank_bri']], true))?->kode_akun
                    : $j->detail->first(fn ($d) => self::sen($d->debet) > 0 && ! in_array($d->kode_akun, $akunPiutang, true))?->kode_akun;

                return ['jurnal' => $j, 'tambah_pokok' => $tambahPokok, 'bayar_pokok' => $bayarPokok, 'bayar_jasa' => $bayarJasa,
                    'lebih' => $lebih, 'saldo_pokok' => $saldoPokok, 'saldo_jasa' => max(0, $saldoJasa), 'rekening' => $rekening];
            });

        $pinjaman = self::sen($kontrak->pinjaman);

        return [
            'kontrak' => $kontrak,
            'posisi' => $posisi,
            'jadwal' => $jadwal,
            'riwayat' => $riwayat,
            'berikutnya' => $berikutnya,
            'lunas_ke' => $lunasKe,
            'persen_lunas' => $pinjaman > 0 ? (int) floor($posisi['angsuran_pokok'] / $pinjaman * 100) : 0,
            'jatuh_tempo_akhir' => Carbon::parse($kontrak->mulai_cicil)->addMonthsNoOverflow(max(0, $kontrak->lama_bulan - 1)),
        ];
    }

    /** Kategori kolektibilitas menurut hari keterlambatan (lihat config/tjsl.php). */
    public static function kolektibilitas(int $hariTelat): string
    {
        foreach (config('tjsl.kolektibilitas') as $nama => $aturan) {
            if ($aturan['sampai_hari'] === null || $hariTelat <= $aturan['sampai_hari']) {
                return $nama;
            }
        }

        return 'Macet';
    }

    /**
     * Daftar kontrak beserta posisinya. Filter: cari, provinsi, kabupaten, sektor, tahun, kolektibilitas, status.
     *
     * @param  array<string, mixed>  $filter
     * @return Collection<int, array{kontrak:Kontrak, posisi:array<string, mixed>}>
     */
    public static function daftarPosisi(string $tanggal, array $filter = []): Collection
    {
        $daftarKontrak = Kontrak::query()
            ->cari($filter['cari'] ?? null)
            ->when($filter['provinsi'] ?? null, fn ($q, $v) => $q->where('provinsi', $v))
            ->when($filter['kabupaten'] ?? null, fn ($q, $v) => $q->where('kabupaten', $v))
            ->when($filter['sektor'] ?? null, fn ($q, $v) => $q->where('sektor', $v))
            ->when($filter['tahun'] ?? null, fn ($q, $v) => $q->whereYear('tanggal_kontrak', $v))
            ->when($filter['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->orderBy('no_kontrak')
            ->get();

        $mutasi = self::mutasiKontrak($tanggal, $daftarKontrak->pluck('no_kontrak')->all());
        $kosong = ['piutang' => 0, 'jasa' => 0, 'lebih' => 0, 'disalurkan' => false];

        return $daftarKontrak
            ->map(fn (Kontrak $k) => ['kontrak' => $k, 'posisi' => self::posisi($k, $tanggal, $mutasi[$k->no_kontrak] ?? $kosong)])
            ->when($filter['kolektibilitas'] ?? null, fn ($c, $v) => $c->filter(fn ($b) => $b['posisi']['kolektibilitas'] === $v))
            ->values();
    }

    /**
     * Pembagian uang cicilan: jasa yang sudah jatuh tempo -> pokok yang sudah jatuh tempo
     * -> angsuran berikutnya (jasa lalu pokok) -> sisanya kelebihan bayar.
     *
     * @return array{pokok:int, jasa:int, lebih:int}
     */
    public static function bagiCicilan(Kontrak $kontrak, int $jumlah, string $tanggal): array
    {
        $posisi = self::posisi($kontrak, $tanggal);
        if (! $posisi['disalurkan']) {
            throw ValidationException::withMessages(['no_kontrak' => "Kontrak {$kontrak->no_kontrak} belum disalurkan, cicilan belum bisa dicatat."]);
        }

        // Sisa tagihan per angsuran setelah dikurangi pembayaran sebelumnya
        $sudahPokok = $posisi['angsuran_pokok'];
        $sudahJasa = $posisi['angsuran_jasa'];
        $hariIni = Carbon::parse($tanggal);
        $sisa = [];
        foreach (self::jadwal($kontrak) as $angsuran) {
            $bayarPokok = min($sudahPokok, $angsuran['pokok']);
            $bayarJasa = min($sudahJasa, $angsuran['jasa']);
            $sudahPokok -= $bayarPokok;
            $sudahJasa -= $bayarJasa;
            $sisa[] = [
                'jatuh_tempo' => $angsuran['jatuh_tempo']->lte($hariIni),
                'pokok' => $angsuran['pokok'] - $bayarPokok,
                'jasa' => $angsuran['jasa'] - $bayarJasa,
            ];
        }

        $uang = $jumlah;
        $hasil = ['pokok' => 0, 'jasa' => 0, 'lebih' => 0];
        $ambil = function (int &$tagihan) use (&$uang): int {
            $bayar = min($uang, $tagihan);
            $uang -= $bayar;
            $tagihan -= $bayar;

            return $bayar;
        };

        foreach ($sisa as &$s) {
            if ($s['jatuh_tempo']) {
                $hasil['jasa'] += $ambil($s['jasa']);
            }
        }
        foreach ($sisa as &$s) {
            if ($s['jatuh_tempo']) {
                $hasil['pokok'] += $ambil($s['pokok']);
            }
        }
        foreach ($sisa as &$s) {
            $hasil['jasa'] += $ambil($s['jasa']);
            $hasil['pokok'] += $ambil($s['pokok']);
        }
        unset($s);

        $hasil['lebih'] = $uang;

        return $hasil;
    }

    /* =========================================================
     |  JURNAL
     * ========================================================= */

    /** Nomor bukti: BKM (angsuran), BKK (penyaluran), BM (lainnya) + YYYYMM + urut 4 digit. */
    public static function nomorBukti(string $jenis, string $tanggal): string
    {
        $awalan = match ($jenis) {
            'Angsuran' => 'BKM',
            'Penyaluran' => 'BKK',
            default => 'BM',
        }.'-'.Carbon::parse($tanggal)->format('Ym').'-';

        $terakhir = Jurnal::query()->where('no_bukti', 'like', $awalan.'%')->lockForUpdate()->max('no_bukti');
        $urut = $terakhir ? (int) substr($terakhir, -4) + 1 : 1;

        return $awalan.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Simpan jurnal seimbang. Bila referensi sudah pernah dipakai, jurnal lama dikembalikan
     * (tidak dobel walau tombol ditekan dua kali).
     *
     * @param  array{tanggal:string, jenis:string, keterangan:string, no_kontrak?:?string, referensi?:?string, otomatis?:bool}  $kepala
     * @param  array<int, array{0:string, 1:int, 2:int}>  $baris  [kode_akun, debet_sen, kredit_sen]
     */
    public static function simpanJurnal(array $kepala, array $baris, ?User $pengguna = null): Jurnal
    {
        $baris = array_values(array_filter($baris, fn ($b) => $b[1] !== 0 || $b[2] !== 0));
        $totalDebet = array_sum(array_column($baris, 1));
        $totalKredit = array_sum(array_column($baris, 2));

        if (count($baris) < 2) {
            throw ValidationException::withMessages(['baris' => 'Jurnal minimal dua baris.']);
        }
        foreach ($baris as [$kode, $debet, $kredit]) {
            if ($debet < 0 || $kredit < 0 || ($debet > 0 && $kredit > 0)) {
                throw ValidationException::withMessages(['baris' => "Baris akun {$kode} harus diisi debet atau kredit saja, tidak boleh negatif."]);
            }
        }
        if ($totalDebet !== $totalKredit || $totalDebet === 0) {
            throw ValidationException::withMessages(['baris' => 'Jurnal tidak seimbang: debet '.self::rupiah($totalDebet).', kredit '.self::rupiah($totalKredit).'.']);
        }
        $akunAda = Akun::query()->aktif()->whereIn('kode', array_column($baris, 0))->pluck('kode')->all();
        $akunSalah = array_diff(array_unique(array_column($baris, 0)), $akunAda);
        if ($akunSalah !== []) {
            throw ValidationException::withMessages(['baris' => 'Akun tidak dikenal atau nonaktif: '.implode(', ', $akunSalah).'.']);
        }

        return DB::transaction(function () use ($kepala, $baris, $pengguna) {
            $referensi = $kepala['referensi'] ?? null;
            if ($referensi !== null) {
                $lama = Jurnal::query()->where('referensi', $referensi)->lockForUpdate()->first();
                if ($lama) {
                    return $lama;
                }
            }

            $jurnal = Jurnal::create([
                'no_bukti' => self::nomorBukti($kepala['jenis'], $kepala['tanggal']),
                'tanggal' => $kepala['tanggal'],
                'jenis' => $kepala['jenis'],
                'no_kontrak' => $kepala['no_kontrak'] ?? null,
                'keterangan' => $kepala['keterangan'],
                'otomatis' => $kepala['otomatis'] ?? false,
                'referensi' => $referensi,
                'dibuat_oleh' => $pengguna?->id,
                // Kolom khusus cicilan (Entry Cicilan): nomor angsuran, jenis bayar, cicilan yang dikoreksi, no. referensi bank
                ...array_intersect_key($kepala, array_flip(['no_angsuran', 'bayar', 'id_koreksi', 'no_referensi'])),
            ]);

            foreach ($baris as [$kode, $debet, $kredit]) {
                $jurnal->detail()->create([
                    'kode_akun' => $kode,
                    'debet' => self::desimal($debet),
                    'kredit' => self::desimal($kredit),
                ]);
            }

            return $jurnal;
        });
    }

    /**
     * Catat cicilan: langsung membuat jurnal angsuran sehingga kartu piutang dan laporan
     * langsung berubah (tidak menunggu akhir bulan).
     *
     * @param  array{pokok:int, jasa:int, lebih:int}|null  $bagianManual
     */
    public static function catatCicilan(
        Kontrak $kontrak,
        string $tanggal,
        int $jumlah,
        string $rekening,
        ?string $keterangan,
        ?string $referensi,
        ?User $pengguna,
        ?array $bagianManual = null,
        array $tambahan = [],
    ): Jurnal {
        if ($jumlah <= 0) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah cicilan harus lebih dari nol.']);
        }

        $jurnal = DB::transaction(function () use ($kontrak, $tanggal, $jumlah, $rekening, $keterangan, $referensi, $pengguna, $bagianManual, $tambahan) {
            Kontrak::query()->whereKey($kontrak->no_kontrak)->lockForUpdate()->first();

            if ($referensi !== null && ($lama = Jurnal::query()->where('referensi', $referensi)->first())) {
                return $lama;
            }

            $bagian = $bagianManual ?? self::bagiCicilan($kontrak, $jumlah, $tanggal);
            if ($bagian['pokok'] + $bagian['jasa'] + $bagian['lebih'] !== $jumlah) {
                throw ValidationException::withMessages(['jumlah' => 'Pokok + jasa + kelebihan harus sama dengan jumlah cicilan.']);
            }
            $posisi = self::posisi($kontrak, $tanggal);
            if (! $posisi['disalurkan']) {
                throw ValidationException::withMessages(['no_kontrak' => "Kontrak {$kontrak->no_kontrak} belum disalurkan."]);
            }
            if ($bagian['pokok'] > $posisi['saldo_pokok']) {
                throw ValidationException::withMessages(['pokok' => 'Pokok melebihi saldo pokok '.self::rupiah($posisi['saldo_pokok']).'.']);
            }

            $akun = config('tjsl.akun');

            return self::simpanJurnal([
                'tanggal' => $tanggal,
                'jenis' => 'Angsuran',
                'no_kontrak' => $kontrak->no_kontrak,
                'keterangan' => $keterangan ?: "Cicilan {$kontrak->no_kontrak} a.n. {$kontrak->nama_mitra}",
                'referensi' => $referensi,
                'otomatis' => true,
                // no_angsuran, bayar, id_koreksi, no_referensi (opsional, dari Entry Cicilan)
                ...array_intersect_key($tambahan, array_flip(['no_angsuran', 'bayar', 'id_koreksi', 'no_referensi'])),
            ], [
                [$rekening, $jumlah, 0],
                [$akun['piutang'], 0, $bagian['pokok']],
                [$akun['pendapatan_jasa'], 0, $bagian['jasa']],
                [$akun['lebih_bayar'], 0, $bagian['lebih']],
            ], $pengguna);
        });

        // Pembayaran terakhir: status kontrak / Mitra Binaan otomatis menjadi Lunas
        self::perbaruiStatusLunas($kontrak);

        return $jurnal;
    }

    /**
     * Rincian satu jurnal cicilan dengan tanda (+/-): jurnal Pembalik bernilai minus,
     * sehingga jumlah per periode tetap benar setelah koreksi.
     *
     * @return array{jumlah:int, pokok:int, jasa:int, lebih:int}
     */
    public static function rincianCicilan(Jurnal $jurnal): array
    {
        $akun = config('tjsl.akun');
        $bersih = fn (string $kode) => $jurnal->detail->where('kode_akun', $kode)->sum(fn ($d) => self::sen($d->kredit) - self::sen($d->debet));
        $pokok = $bersih($akun['piutang']);
        $jasa = $bersih($akun['pendapatan_jasa']);
        $lebih = $bersih($akun['lebih_bayar']);

        return ['jumlah' => $pokok + $jasa + $lebih, 'pokok' => $pokok, 'jasa' => $jasa, 'lebih' => $lebih];
    }

    /**
     * Koreksi cicilan tanpa mengubah atau menghapus data lama:
     * 1) jurnal Pembalik membalik semua baris jurnal lama (debet <-> kredit),
     * 2) jurnal Koreksi mencatat cicilan yang benar (pembagian otomatis atau manual),
     * 3) jejak audit menyimpan siapa, kapan, alasan, data sebelum dan sesudah.
     * Semuanya dalam satu DB transaction.
     *
     * @param  array{pokok:int, jasa:int, lebih:int}|null  $bagianManual
     * @return array{pembalik:Jurnal, baru:Jurnal}
     */
    public static function koreksiCicilan(
        Jurnal $lama,
        Kontrak $kontrak,
        string $tanggal,
        int $jumlah,
        string $rekening,
        ?string $keterangan,
        string $referensi,
        array $tambahan,
        string $alasan,
        User $pengguna,
        ?string $alamatIp = null,
        ?array $bagianManual = null,
    ): array {
        $hasil = DB::transaction(function () use ($lama, $kontrak, $tanggal, $jumlah, $rekening, $keterangan, $referensi, $tambahan, $alasan, $pengguna, $alamatIp, $bagianManual) {
            Kontrak::query()->whereKey($kontrak->no_kontrak)->lockForUpdate()->first();
            $lama = Jurnal::query()->with('detail')->lockForUpdate()->findOrFail($lama->id);

            // Tombol ditekan dua kali: kembalikan hasil koreksi yang sudah tersimpan
            if ($baru = Jurnal::query()->where('referensi', $referensi)->first()) {
                return ['pembalik' => $lama->pembalik()->firstOrFail(), 'baru' => $baru, 'ulang' => true];
            }
            if ($lama->jenis !== 'Angsuran' || $lama->no_kontrak !== $kontrak->no_kontrak) {
                throw ValidationException::withMessages(['id_koreksi' => 'Cicilan yang dikoreksi bukan milik kontrak ini.']);
            }
            if ($lama->jenisBayar() === 'Pembalik') {
                throw ValidationException::withMessages(['id_koreksi' => 'Jurnal pembalik tidak bisa dikoreksi.']);
            }
            if ($lama->pembalik()->exists()) {
                throw ValidationException::withMessages(['id_koreksi' => "Cicilan {$lama->no_bukti} sudah pernah dikoreksi."]);
            }

            $sebelum = [
                'no_bukti' => $lama->no_bukti,
                'tanggal' => $lama->tanggal->toDateString(),
                'no_angsuran' => $lama->no_angsuran,
                'bayar' => $lama->jenisBayar(),
                'no_referensi' => $lama->no_referensi ?? (str_starts_with((string) $lama->referensi, 'mutasi:') ? substr($lama->referensi, 7) : null),
                'keterangan' => $lama->keterangan,
                ...self::rincianCicilan($lama),
                'baris' => $lama->detail->map(fn ($d) => ['akun' => $d->kode_akun, 'debet' => self::sen($d->debet), 'kredit' => self::sen($d->kredit)])->values()->all(),
            ];

            // 1) Pembalik: baris jurnal lama dibalik apa adanya, bertanggal sama dengan cicilan lama
            //    supaya saldo pada tanggal berapa pun tidak menghitung cicilan lama
            $pembalik = self::simpanJurnal([
                'tanggal' => $lama->tanggal->toDateString(),
                'jenis' => 'Angsuran',
                'no_kontrak' => $kontrak->no_kontrak,
                'keterangan' => "Pembalik {$lama->no_bukti} (koreksi): {$alasan}",
                'referensi' => 'balik:'.$lama->id,
                'otomatis' => true,
                'no_angsuran' => $lama->no_angsuran,
                'bayar' => 'Pembalik',
                'id_koreksi' => $lama->id,
            ], $lama->detail->map(fn ($d) => [$d->kode_akun, self::sen($d->kredit), self::sen($d->debet)])->all(), $pengguna);

            // 2) Cicilan yang benar, dihitung setelah cicilan lama dibalik
            $baru = self::catatCicilan($kontrak, $tanggal, $jumlah, $rekening,
                $keterangan ?: "Koreksi {$lama->no_bukti} · cicilan {$kontrak->no_kontrak} a.n. {$kontrak->nama_mitra}",
                $referensi, $pengguna, $bagianManual, ['bayar' => 'Koreksi', 'id_koreksi' => $lama->id] + $tambahan);
            $baru->load('detail');

            // 3) Jejak audit
            JejakAudit::create([
                'id_pengguna' => $pengguna->id,
                'aksi' => 'Koreksi cicilan',
                'no_kontrak' => $kontrak->no_kontrak,
                'tabel' => 'jurnal',
                'id_data' => $lama->id,
                'alasan' => $alasan,
                'data_sebelum' => $sebelum,
                'data_sesudah' => [
                    'no_bukti_pembalik' => $pembalik->no_bukti,
                    'no_bukti' => $baru->no_bukti,
                    'tanggal' => $baru->tanggal->toDateString(),
                    'no_angsuran' => $baru->no_angsuran,
                    'no_referensi' => $baru->no_referensi,
                    'keterangan' => $baru->keterangan,
                    ...self::rincianCicilan($baru),
                    'baris' => $baru->detail->map(fn ($d) => ['akun' => $d->kode_akun, 'debet' => self::sen($d->debet), 'kredit' => self::sen($d->kredit)])->values()->all(),
                ],
                'alamat_ip' => $alamatIp,
            ]);

            return ['pembalik' => $pembalik, 'baru' => $baru, 'ulang' => false];
        });

        self::perbaruiStatusLunas($kontrak);

        return $hasil;
    }

    /**
     * Ubah cicilan yang sudah tersimpan (koreksi salah catat). Jurnal angsuran yang sama diperbarui:
     * nomor bukti tetap, baris jurnalnya dihitung ulang sehingga kartu piutang, buku besar,
     * neraca saldo, dan laporan ikut berubah. Cicilan lama dikeluarkan dulu dari perhitungan saldo.
     */
    public static function ubahCicilan(
        Jurnal $jurnal,
        Kontrak $kontrak,
        string $tanggal,
        int $jumlah,
        ?string $keterangan,
        ?string $referensi,
        ?array $bagianManual = null,
    ): Jurnal {
        if ($jurnal->jenis !== 'Angsuran') {
            throw ValidationException::withMessages(['no_kontrak' => 'Jurnal ini bukan jurnal cicilan.']);
        }
        if ($jumlah <= 0) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah cicilan harus lebih dari nol.']);
        }

        $kontrakLama = $jurnal->no_kontrak;
        $hasil = DB::transaction(function () use ($jurnal, $kontrak, $tanggal, $jumlah, $keterangan, $referensi, $bagianManual) {
            Kontrak::query()->whereIn('no_kontrak', array_filter([$kontrak->no_kontrak, $jurnal->no_kontrak]))->lockForUpdate()->get();
            $jurnal = Jurnal::query()->lockForUpdate()->findOrFail($jurnal->id);
            $rekening = $jurnal->detail()->where('debet', '>', 0)->value('kode_akun') ?? config('tjsl.bank_utama');

            // Keluarkan cicilan lama dari perhitungan; bila validasi gagal, transaksi dibatalkan dan data lama kembali
            $jurnal->detail()->delete();

            $posisi = self::posisi($kontrak, $tanggal);
            if (! $posisi['disalurkan']) {
                throw ValidationException::withMessages(['no_kontrak' => "Kontrak {$kontrak->no_kontrak} belum disalurkan."]);
            }
            $bagian = $bagianManual ?? self::bagiCicilan($kontrak, $jumlah, $tanggal);
            if ($bagian['pokok'] + $bagian['jasa'] + $bagian['lebih'] !== $jumlah) {
                throw ValidationException::withMessages(['jumlah' => 'Pokok + jasa + kelebihan harus sama dengan jumlah cicilan.']);
            }
            if ($bagian['pokok'] > $posisi['saldo_pokok']) {
                throw ValidationException::withMessages(['pokok' => 'Pokok melebihi saldo pokok '.self::rupiah($posisi['saldo_pokok']).'.']);
            }

            $jurnal->update([
                'tanggal' => $tanggal,
                'no_kontrak' => $kontrak->no_kontrak,
                'keterangan' => $keterangan ?: "Cicilan {$kontrak->no_kontrak} a.n. {$kontrak->nama_mitra}",
                'referensi' => $referensi,
            ]);

            $akun = config('tjsl.akun');
            foreach ([[$rekening, $jumlah, 0], [$akun['piutang'], 0, $bagian['pokok']], [$akun['pendapatan_jasa'], 0, $bagian['jasa']], [$akun['lebih_bayar'], 0, $bagian['lebih']]] as [$kode, $debet, $kredit]) {
                if ($debet !== 0 || $kredit !== 0) {
                    $jurnal->detail()->create(['kode_akun' => $kode, 'debet' => self::desimal($debet), 'kredit' => self::desimal($kredit)]);
                }
            }

            return $jurnal->fresh(['detail', 'kontrak']);
        });

        // Koreksi cicilan bisa membuat kontrak lunas atau kembali aktif
        self::perbaruiStatusLunas($kontrak);
        if ($kontrakLama && $kontrakLama !== $kontrak->no_kontrak && ($lama = Kontrak::find($kontrakLama))) {
            self::perbaruiStatusLunas($lama);
        }

        return $hasil;
    }

    /** Tanggal jatuh tempo kontrak = jatuh tempo angsuran terakhir pada jadwal. */
    public static function jatuhTempoAkhir(Kontrak $kontrak): ?\Illuminate\Support\Carbon
    {
        $jadwal = self::jadwal($kontrak);

        return $jadwal ? end($jadwal)['jatuh_tempo']->copy() : null;
    }

    /** Tanggal realisasi: isian manual bila ada, selain itu otomatis dari tanggal penyaluran dana. */
    public static function tanggalRealisasi(Kontrak $kontrak): ?\Illuminate\Support\Carbon
    {
        if ($kontrak->tanggal_realisasi) {
            return $kontrak->tanggal_realisasi->copy();
        }
        $tanggal = $kontrak->relationLoaded('penyaluran') ? $kontrak->penyaluran?->tanggal : $kontrak->penyaluran()->value('tanggal');

        return $tanggal ? \Illuminate\Support\Carbon::parse($tanggal) : null;
    }

    /**
     * Tanggal mutasi bermasalah: tanggal kontrak mulai masuk kolektibilitas Kurang Lancar
     * (tunggakan tertua melewati batas Lancar), berlaku sampai Macet. Null bila masih Lancar/lunas.
     */
    public static function tanggalBermasalah(array $posisi, string $tanggal): ?\Illuminate\Support\Carbon
    {
        $batasLancar = (int) (config('tjsl.kolektibilitas.Lancar.sampai_hari') ?? 30);
        if (($posisi['telat'] ?? 0) <= $batasLancar || in_array($posisi['kolektibilitas'] ?? '', ['Lancar', 'Lunas', 'Belum Disalurkan'], true)) {
            return null;
        }

        return \Illuminate\Support\Carbon::parse($tanggal)->startOfDay()->subDays($posisi['telat'])->addDays($batasLancar + 1);
    }

    /**
     * Status kontrak (= status Mitra Binaan) mengikuti pembayaran: Lunas bila pokok dan jasa sudah
     * terbayar seluruhnya, kembali Aktif bila setelah koreksi ternyata masih ada sisa.
     * Status "Hapus Buku" diatur manual dan tidak diubah.
     */
    public static function perbaruiStatusLunas(Kontrak $kontrak): string
    {
        $kontrak = Kontrak::query()->find($kontrak->no_kontrak) ?? $kontrak;
        if ($kontrak->status === 'Hapus Buku') {
            return $kontrak->status;
        }
        $posisi = self::posisi($kontrak, now()->toDateString());
        $baru = $posisi['lunas'] ? 'Lunas' : ($kontrak->status === 'Lunas' && $posisi['disalurkan'] ? 'Aktif' : $kontrak->status);
        if ($baru !== $kontrak->status) {
            $kontrak->update(['status' => $baru]);
        }

        return $baru;
    }

    /** Kolom identitas yang sama antara proposal (kiri) dan kontrak/Mitra Binaan (kanan). */
    public const IDENTITAS = [
        'nama' => 'nama_mitra', 'nama_usaha' => 'nama_usaha', 'no_ktp' => 'no_ktp', 'no_telp' => 'no_telp',
        'alamat' => 'alamat', 'alamat_usaha' => 'alamat_usaha', 'provinsi' => 'provinsi', 'kabupaten' => 'kabupaten', 'sektor' => 'sektor',
    ];

    /**
     * Setelah data Mitra Binaan (kontrak) diubah: samakan proposal asal, survei terakhir (mulai usaha),
     * dan nama akun Portal Mitra supaya data di semua menu tetap sama.
     */
    public static function samakanDariKontrak(Kontrak $kontrak): void
    {
        if ($kontrak->id_proposal && ($proposal = Proposal::query()->find($kontrak->id_proposal))) {
            $proposal->update(collect(self::IDENTITAS)->mapWithKeys(fn ($kanan, $kiri) => [$kiri => $kontrak->{$kanan}])->all());
            if ($kontrak->mulai_usaha && ($survei = $proposal->survei()->orderByDesc('tanggal')->orderByDesc('id')->first())) {
                $survei->update(['mulai_usaha' => $kontrak->mulai_usaha]);
            }
        }
        User::query()->where('no_kontrak', $kontrak->no_kontrak)->update(['nama' => $kontrak->nama_mitra]);
    }

    /** Setelah proposal yang sudah berkontrak diubah: samakan data Mitra Binaan (kontrak) dan nama akun Portal Mitra. */
    public static function samakanDariProposal(Proposal $proposal): void
    {
        $kontrak = Kontrak::query()->where('id_proposal', $proposal->id)->first();
        if (! $kontrak) {
            return;
        }
        $kontrak->update(collect(self::IDENTITAS)->mapWithKeys(fn ($kanan, $kiri) => [$kanan => $proposal->{$kiri}])->all());
        User::query()->where('no_kontrak', $kontrak->no_kontrak)->update(['nama' => $kontrak->nama_mitra]);
    }

    /** Catat penyaluran pinjaman (sekali per kontrak). */
    public static function catatPenyaluran(Kontrak $kontrak, string $tanggal, string $rekening, ?User $pengguna): Jurnal
    {
        $pinjaman = self::sen($kontrak->pinjaman);

        return self::simpanJurnal([
            'tanggal' => $tanggal,
            'jenis' => 'Penyaluran',
            'no_kontrak' => $kontrak->no_kontrak,
            'keterangan' => "Penyaluran pinjaman {$kontrak->no_kontrak} a.n. {$kontrak->nama_mitra}",
            'referensi' => 'penyaluran:'.$kontrak->no_kontrak,
            'otomatis' => true,
        ], [
            [config('tjsl.akun.piutang'), $pinjaman, 0],
            [$rekening, 0, $pinjaman],
        ], $pengguna);
    }

    /**
     * Catat data penyaluran dan langsung buat jurnalnya (Dr Piutang MB, Cr Bank).
     *
     * @param  array{tanggal:string, rekening_sumber:string, bank_tujuan?:?string, no_rekening_tujuan?:?string, atas_nama?:?string, no_referensi?:?string, keterangan?:?string}  $data
     */
    public static function salurkan(Kontrak $kontrak, array $data, ?User $pengguna): Penyaluran
    {
        return DB::transaction(function () use ($kontrak, $data, $pengguna) {
            Kontrak::query()->whereKey($kontrak->no_kontrak)->lockForUpdate()->first();
            $penyaluran = Penyaluran::query()->where('no_kontrak', $kontrak->no_kontrak)->first()
                ?? Penyaluran::create($data + [
                    'no_kontrak' => $kontrak->no_kontrak,
                    'jumlah' => $kontrak->pinjaman,
                    'dicatat_oleh' => $pengguna?->id,
                ]);

            if (! $penyaluran->id_jurnal) {
                $jurnal = self::catatPenyaluran($kontrak, $penyaluran->tanggal->toDateString(), $penyaluran->rekening_sumber, $pengguna);
                $penyaluran->update(['id_jurnal' => $jurnal->id]);
            }

            return $penyaluran;
        });
    }

    /**
     * Generate jurnal otomatis untuk transaksi yang belum berjurnal: data penyaluran dan
     * konfirmasi pembayaran yang sudah disetujui (mis. data hasil impor/migrasi SQL).
     *
     * @return array{penyaluran:int, angsuran:int}
     */
    public static function generateJurnal(?User $pengguna): array
    {
        $hasil = ['penyaluran' => 0, 'angsuran' => 0];

        foreach (Penyaluran::query()->whereNull('id_jurnal')->with('kontrak')->get() as $penyaluran) {
            $jurnal = self::catatPenyaluran($penyaluran->kontrak, $penyaluran->tanggal->toDateString(), $penyaluran->rekening_sumber, $pengguna);
            $penyaluran->update(['id_jurnal' => $jurnal->id]);
            $hasil['penyaluran']++;
        }

        foreach (Konfirmasi::query()->where('status', 'Diterima')->whereNull('id_jurnal')->with('pengguna.kontrak')->get() as $konfirmasi) {
            $kontrak = $konfirmasi->pengguna?->kontrak;
            if (! $kontrak) {
                continue;
            }
            $jurnal = self::catatCicilan($kontrak, $konfirmasi->tanggal_bayar->toDateString(), self::sen($konfirmasi->jumlah),
                config('tjsl.bank_utama'), "Cicilan {$kontrak->no_kontrak} a.n. {$kontrak->nama_mitra} (konfirmasi #{$konfirmasi->id})",
                'konfirmasi:'.$konfirmasi->id, $pengguna);
            $konfirmasi->update(['id_jurnal' => $jurnal->id]);
            $hasil['angsuran']++;
        }

        return $hasil;
    }

    /* =========================================================
     |  BUKU BESAR DAN NERACA SALDO
     * ========================================================= */

    /** Saldo akun (sen, menurut posisi normal) dari semua jurnal sebelum tanggal. */
    public static function saldoSebelum(Akun $akun, string $tanggal): int
    {
        $jumlah = DB::table('jurnal_detail')
            ->join('jurnal', 'jurnal.id', '=', 'jurnal_detail.id_jurnal')
            ->where('jurnal_detail.kode_akun', $akun->kode)
            ->where('jurnal.tanggal', '<', $tanggal)
            ->selectRaw('COALESCE(SUM(debet),0) as debet, COALESCE(SUM(kredit),0) as kredit')
            ->first();

        $selisih = self::sen($jumlah->debet) - self::sen($jumlah->kredit);

        return $akun->posisi === 'D' ? $selisih : -$selisih;
    }

    /** @return array<string, mixed> */
    public static function bukuBesar(Akun $akun, string $dari, string $sampai): array
    {
        $saldo = self::saldoSebelum($akun, $dari);
        $awal = $saldo;
        $baris = [];

        $mutasi = DB::table('jurnal_detail')
            ->join('jurnal', 'jurnal.id', '=', 'jurnal_detail.id_jurnal')
            ->where('jurnal_detail.kode_akun', $akun->kode)
            ->whereBetween('jurnal.tanggal', [$dari, $sampai])
            ->orderBy('jurnal.tanggal')->orderBy('jurnal.id')
            ->select('jurnal.id', 'jurnal.tanggal', 'jurnal.no_bukti', 'jurnal.jenis', 'jurnal.no_kontrak', 'jurnal.keterangan', 'jurnal_detail.debet', 'jurnal_detail.kredit')
            ->get();

        $totalDebet = 0;
        $totalKredit = 0;
        foreach ($mutasi as $m) {
            $debet = self::sen($m->debet);
            $kredit = self::sen($m->kredit);
            $totalDebet += $debet;
            $totalKredit += $kredit;
            $saldo += $akun->posisi === 'D' ? $debet - $kredit : $kredit - $debet;
            $baris[] = (array) $m + ['debet_sen' => $debet, 'kredit_sen' => $kredit, 'saldo' => $saldo];
        }

        return ['saldo_awal' => $awal, 'baris' => $baris, 'total_debet' => $totalDebet, 'total_kredit' => $totalKredit, 'saldo_akhir' => $saldo];
    }

    /** @return array<string, mixed> */
    public static function neracaSaldo(string $dari, string $sampai): array
    {
        $mutasi = DB::table('jurnal_detail')
            ->join('jurnal', 'jurnal.id', '=', 'jurnal_detail.id_jurnal')
            ->where('jurnal.tanggal', '<=', $sampai)
            ->groupBy('jurnal_detail.kode_akun')
            ->selectRaw('jurnal_detail.kode_akun,
                SUM(CASE WHEN jurnal.tanggal < ? THEN debet ELSE 0 END) as awal_debet,
                SUM(CASE WHEN jurnal.tanggal < ? THEN kredit ELSE 0 END) as awal_kredit,
                SUM(CASE WHEN jurnal.tanggal >= ? THEN debet ELSE 0 END) as debet,
                SUM(CASE WHEN jurnal.tanggal >= ? THEN kredit ELSE 0 END) as kredit', [$dari, $dari, $dari, $dari])
            ->get()->keyBy('kode_akun');

        $baris = [];
        $total = array_fill_keys(['awal_debet', 'awal_kredit', 'debet', 'kredit', 'akhir_debet', 'akhir_kredit'], 0);

        foreach (Akun::query()->orderBy('kode')->get() as $akun) {
            $m = $mutasi[$akun->kode] ?? null;
            $awal = $m ? self::sen($m->awal_debet) - self::sen($m->awal_kredit) : 0;
            $debet = $m ? self::sen($m->debet) : 0;
            $kredit = $m ? self::sen($m->kredit) : 0;
            $akhir = $awal + $debet - $kredit;

            if ($awal === 0 && $debet === 0 && $kredit === 0) {
                continue;
            }

            $isi = [
                'akun' => $akun,
                'awal_debet' => max($awal, 0), 'awal_kredit' => max(-$awal, 0),
                'debet' => $debet, 'kredit' => $kredit,
                'akhir_debet' => max($akhir, 0), 'akhir_kredit' => max(-$akhir, 0),
            ];
            foreach ($total as $kunci => $nilai) {
                $total[$kunci] = $nilai + $isi[$kunci];
            }
            $baris[] = $isi;
        }

        return ['baris' => $baris, 'total' => $total, 'seimbang' => $total['akhir_debet'] === $total['akhir_kredit']];
    }


    /* =========================================================
     |  LAPORAN KEUANGAN (format Laporan Manajemen Program TJSL)
     * ========================================================= */

    /** Saldo semua akun (sen, menurut posisi normal) sampai dengan tanggal, termasuk tanggal itu. */
    public static function saldoSemuaAkun(string $sampai): array
    {
        $hasil = DB::table('jurnal_detail')
            ->join('jurnal', 'jurnal.id', '=', 'jurnal_detail.id_jurnal')
            ->join('akun', 'akun.kode', '=', 'jurnal_detail.kode_akun')
            ->where('jurnal.tanggal', '<=', $sampai)
            ->groupBy('jurnal_detail.kode_akun', 'akun.posisi')
            ->selectRaw('jurnal_detail.kode_akun, akun.posisi, SUM(debet) as debet, SUM(kredit) as kredit')
            ->get();

        $saldo = [];
        foreach ($hasil as $h) {
            $selisih = self::sen($h->debet) - self::sen($h->kredit);
            $saldo[$h->kode_akun] = $h->posisi === 'D' ? $selisih : -$selisih;
        }

        return $saldo;
    }

    /** Mutasi semua akun pada rentang tanggal: kode => [debet, kredit] (sen). */
    public static function mutasiSemuaAkun(string $dari, string $sampai): array
    {
        return DB::table('jurnal_detail')
            ->join('jurnal', 'jurnal.id', '=', 'jurnal_detail.id_jurnal')
            ->whereBetween('jurnal.tanggal', [$dari, $sampai])
            ->groupBy('jurnal_detail.kode_akun')
            ->selectRaw('jurnal_detail.kode_akun, SUM(debet) as debet, SUM(kredit) as kredit')
            ->get()
            ->mapWithKeys(fn ($m) => [$m->kode_akun => ['debet' => self::sen($m->debet), 'kredit' => self::sen($m->kredit)]])
            ->all();
    }

    /** Total aset neto (akun aset neto + surplus/defisit kumulatif yang belum ditutup). */
    public static function asetNeto(string $sampai): int
    {
        $saldo = self::saldoSemuaAkun($sampai);
        $total = 0;
        foreach (Akun::all() as $akun) {
            $nilai = $saldo[$akun->kode] ?? 0;
            $total += match ($akun->golongan) {
                'Aset Neto', 'Pendapatan' => $nilai,
                'Beban' => -$nilai,
                default => 0,
            };
        }

        return $total;
    }

    /** Akhir tahun sebelumnya dari suatu tanggal, mis. 2026-05-31 -> 2025-12-31. */
    public static function akhirTahunLalu(string $tanggal): string
    {
        return Carbon::parse($tanggal)->subYear()->endOfYear()->toDateString();
    }

    /**
     * Laporan Posisi Keuangan per tanggal dibanding 31 Desember tahun lalu.
     * Akun lawan (penyisihan, akumulasi penyusutan) tampil negatif seperti laporan manajemen.
     *
     * @return array<string, mixed>
     */
    public static function laporanPosisi(string $tanggal): array
    {
        $kolom = [$tanggal, self::akhirTahunLalu($tanggal)];
        $saldo = array_map(fn ($t) => self::saldoSemuaAkun($t), $kolom);
        $surplus = array_map(fn ($t) => self::asetNeto($t), $kolom);
        $akunKas = config('tjsl.akun.kas');
        $akunTidakTerikat = config('tjsl.akun.aset_neto_tidak_terikat');
        $semuaAkun = Akun::query()->orderBy('kode')->get();

        $nilai = function (Akun $akun, int $i) use ($saldo): int {
            $isi = $saldo[$i][$akun->kode] ?? 0;
            $sisiAset = in_array($akun->golongan, ['Aset Lancar', 'Aset Tetap', 'Aset Lain-lain'], true);

            return ($sisiAset ? $akun->posisi === 'D' : $akun->posisi === 'K') ? $isi : -$isi;
        };

        $kelompok = function (string $golongan) use ($semuaAkun, $nilai, $akunKas): array {
            $baris = [];
            $bank = null;
            foreach ($semuaAkun->where('golongan', $golongan) as $akun) {
                $angka = [$nilai($akun, 0), $nilai($akun, 1)];
                if ($akun->kas && $akun->kode !== $akunKas) {
                    $bank ??= ['nama' => 'Bank', 'nilai' => [0, 0]];
                    $bank['nilai'] = [$bank['nilai'][0] + $angka[0], $bank['nilai'][1] + $angka[1]];
                    if (! isset($baris['bank'])) {
                        $baris['bank'] = null;
                    }
                    continue;
                }
                $baris[$akun->kode] = ['nama' => $akun->nama, 'nilai' => $angka];
            }
            if ($bank) {
                $baris['bank'] = $bank;
            }
            $baris = array_values(array_filter($baris));

            return ['baris' => $baris, 'jumlah' => [array_sum(array_map(fn ($b) => $b['nilai'][0], $baris)), array_sum(array_map(fn ($b) => $b['nilai'][1], $baris))]];
        };

        $asetLancar = $kelompok('Aset Lancar');
        $asetTetap = $kelompok('Aset Tetap');
        $asetLain = $kelompok('Aset Lain-lain');
        $pendek = $kelompok('Liabilitas Jangka Pendek');
        $panjang = $kelompok('Liabilitas Jangka Panjang');

        $asetNetoBaris = [];
        foreach ($semuaAkun->where('golongan', 'Aset Neto') as $akun) {
            $asetNetoBaris[] = ['nama' => $akun->nama, 'nilai' => [$nilai($akun, 0), $nilai($akun, 1)], 'kode' => $akun->kode];
        }
        // Surplus/defisit yang belum ditutup digabung ke Aset Neto Tidak Terikat
        $totalAkunNeto = [array_sum(array_map(fn ($b) => $b['nilai'][0], $asetNetoBaris)), array_sum(array_map(fn ($b) => $b['nilai'][1], $asetNetoBaris))];
        foreach ($asetNetoBaris as &$b) {
            if ($b['kode'] === $akunTidakTerikat) {
                $b['nilai'] = [$b['nilai'][0] + $surplus[0] - $totalAkunNeto[0], $b['nilai'][1] + $surplus[1] - $totalAkunNeto[1]];
            }
        }
        unset($b);

        $jumlah = fn (array ...$daftar) => [array_sum(array_map(fn ($d) => $d['jumlah'][0], $daftar)), array_sum(array_map(fn ($d) => $d['jumlah'][1], $daftar))];
        $totalAset = $jumlah($asetLancar, $asetTetap, $asetLain);
        $totalLiabilitas = $jumlah($pendek, $panjang);

        return [
            'kolom' => $kolom,
            'aset_lancar' => $asetLancar, 'aset_tetap' => $asetTetap, 'aset_lain' => $asetLain,
            'jumlah_aset' => $totalAset,
            'liabilitas_pendek' => $pendek, 'liabilitas_panjang' => $panjang,
            'jumlah_liabilitas' => $totalLiabilitas,
            'aset_neto' => ['baris' => $asetNetoBaris, 'jumlah' => $surplus],
            'jumlah_pasiva' => [$totalLiabilitas[0] + $surplus[0], $totalLiabilitas[1] + $surplus[1]],
            'seimbang' => $totalAset[0] === $totalLiabilitas[0] + $surplus[0] && $totalAset[1] === $totalLiabilitas[1] + $surplus[1],
        ];
    }

    /**
     * Tiga kolom laporan: periode berjalan (bulan/triwulan), s.d. periode (sejak 1 Januari), tahun lalu.
     *
     * @return array<int, array{0:string, 1:string}>
     */
    public static function kolomPeriode(string $dari, string $sampai): array
    {
        $akhir = Carbon::parse($sampai);

        return [
            [$dari, $sampai],
            [$akhir->copy()->startOfYear()->toDateString(), $sampai],
            [$akhir->copy()->subYear()->startOfYear()->toDateString(), $akhir->copy()->subYear()->endOfYear()->toDateString()],
        ];
    }

    /** @return array<string, mixed> */
    public static function laporanAktivitas(string $dari, string $sampai): array
    {
        $kolom = self::kolomPeriode($dari, $sampai);
        $mutasi = array_map(fn ($k) => self::mutasiSemuaAkun($k[0], $k[1]), $kolom);
        $semuaAkun = Akun::query()->orderBy('kode')->get();

        $baris = function (string $golongan) use ($semuaAkun, $mutasi): array {
            return $semuaAkun->where('golongan', $golongan)->map(fn (Akun $a) => [
                'nama' => $a->nama,
                'nilai' => array_map(function ($m) use ($a) {
                    $isi = $m[$a->kode] ?? ['debet' => 0, 'kredit' => 0];

                    return $a->golongan === 'Beban' ? -($isi['debet'] - $isi['kredit']) : $isi['kredit'] - $isi['debet'];
                }, $mutasi),
            ])->values()->all();
        };

        $jumlah = fn (array $daftar) => array_map(fn ($i) => array_sum(array_map(fn ($b) => $b['nilai'][$i], $daftar)), [0, 1, 2]);
        $pendapatan = $baris('Pendapatan');
        $beban = $baris('Beban');
        $langsung = array_map(function ($m) use ($semuaAkun) {
            $total = 0;
            foreach ($semuaAkun->where('golongan', 'Aset Neto') as $a) {
                $isi = $m[$a->kode] ?? ['debet' => 0, 'kredit' => 0];
                $total += $isi['kredit'] - $isi['debet'];
            }

            return $total;
        }, $mutasi);

        $awal = array_map(fn ($k) => self::asetNeto(Carbon::parse($k[0])->subDay()->toDateString()), $kolom);
        $akhir = array_map(fn ($k) => self::asetNeto($k[1]), $kolom);
        $jumlahPendapatan = $jumlah($pendapatan);
        $jumlahBeban = $jumlah($beban);

        return [
            'kolom' => $kolom,
            'aset_neto_awal' => $awal,
            'aset_neto_akhir' => $akhir,
            'kenaikan' => array_map(fn ($i) => $akhir[$i] - $awal[$i], [0, 1, 2]),
            'pendapatan' => $pendapatan,
            'jumlah_pendapatan' => $jumlahPendapatan,
            'beban' => $beban,
            'jumlah_beban' => $jumlahBeban,
            'dana_langsung' => $langsung,
            'kenaikan_tidak_terikat' => array_map(fn ($i) => $jumlahPendapatan[$i] + $jumlahBeban[$i] + $langsung[$i], [0, 1, 2]),
        ];
    }

    /** @return array<string, mixed> */
    public static function laporanArusKas(string $dari, string $sampai): array
    {
        $akun = config('tjsl.akun');
        $kolom = self::kolomPeriode($dari, $sampai);
        $kodeKas = Akun::query()->where('kas', true)->pluck('kode')->all();

        $susunan = [
            'terima' => [
                'Pengembalian Pinjaman Mitra Binaan', 'Angsuran Belum Teridentifikasi', 'Pendapatan Jasa Administrasi Pinjaman',
                'Pendapatan Jasa Giro/Bunga Deposito', 'Pendapatan lain-lain',
            ],
            'keluar' => [
                'Penyaluran Pinjaman Kemitraan', 'Dana Pembinaan Kemitraan', 'Dana Bina Lingkungan', 'Beban Pembinaan',
                'Beban Upah Tenaga Harian', 'Beban Administrasi dan Umum', 'Pembayaran Beban Pemeliharaan',
                'Pembayaran Kelebihan Angsuran', 'Pengeluaran lain-lain',
            ],
            'investasi' => ['Pembelian Aktiva Tetap'],
            'pendanaan' => ['Penerimaan (pengembalian) dana program'],
        ];

        $tujuan = function (string $kode, int $arus) use ($akun): array {
            return match (true) {
                in_array($kode, [$akun['piutang'], $akun['piutang_bermasalah']], true) => $arus >= 0 ? ['terima', 'Pengembalian Pinjaman Mitra Binaan'] : ['keluar', 'Penyaluran Pinjaman Kemitraan'],
                $kode === $akun['lebih_bayar'] => $arus >= 0 ? ['terima', 'Pengembalian Pinjaman Mitra Binaan'] : ['keluar', 'Pembayaran Kelebihan Angsuran'],
                $kode === $akun['belum_teridentifikasi'] => ['terima', 'Angsuran Belum Teridentifikasi'],
                $kode === $akun['pendapatan_jasa'] => ['terima', 'Pendapatan Jasa Administrasi Pinjaman'],
                $kode === $akun['jasa_giro'] => ['terima', 'Pendapatan Jasa Giro/Bunga Deposito'],
                $kode === $akun['pendapatan_lain'] => ['terima', 'Pendapatan lain-lain'],
                $kode === $akun['dana_pembinaan'] => ['keluar', 'Dana Pembinaan Kemitraan'],
                $kode === $akun['dana_bina_lingkungan'] => ['keluar', 'Dana Bina Lingkungan'],
                $kode === $akun['beban_administrasi'] => ['keluar', 'Beban Administrasi dan Umum'],
                $kode === $akun['beban_pemeliharaan'] => ['keluar', 'Pembayaran Beban Pemeliharaan'],
                $kode === $akun['inventaris'] => ['investasi', 'Pembelian Aktiva Tetap'],
                str_starts_with($kode, '3-') => ['pendanaan', 'Penerimaan (pengembalian) dana program'],
                default => $arus >= 0 ? ['terima', 'Pendapatan lain-lain'] : ['keluar', 'Pengeluaran lain-lain'],
            };
        };

        $hasil = [];
        foreach ($kolom as $i => [$awalKolom, $akhirKolom]) {
            $nilai = [];
            foreach ($susunan as $bagian => $daftar) {
                foreach ($daftar as $label) {
                    $nilai[$bagian][$label] = 0;
                }
            }

            $baris = DB::table('jurnal_detail')
                ->join('jurnal', 'jurnal.id', '=', 'jurnal_detail.id_jurnal')
                ->whereBetween('jurnal.tanggal', [$awalKolom, $akhirKolom])
                ->whereIn('jurnal_detail.id_jurnal', fn ($q) => $q->select('id_jurnal')->from('jurnal_detail')->whereIn('kode_akun', $kodeKas))
                ->whereNotIn('jurnal_detail.kode_akun', $kodeKas)
                ->select('jurnal_detail.kode_akun', 'jurnal_detail.debet', 'jurnal_detail.kredit')
                ->get();

            foreach ($baris as $b) {
                $arus = self::sen($b->kredit) - self::sen($b->debet);
                [$bagian, $label] = $tujuan($b->kode_akun, $arus);
                $nilai[$bagian][$label] += $arus;
            }

            $kasAwal = array_sum(array_intersect_key(self::saldoSemuaAkun(Carbon::parse($awalKolom)->subDay()->toDateString()), array_flip($kodeKas)));
            $kasAkhir = array_sum(array_intersect_key(self::saldoSemuaAkun($akhirKolom), array_flip($kodeKas)));
            $operasi = array_sum($nilai['terima']) + array_sum($nilai['keluar']);
            $hasil[$i] = [
                'nilai' => $nilai,
                'operasi' => $operasi,
                'investasi' => array_sum($nilai['investasi']),
                'pendanaan' => array_sum($nilai['pendanaan']),
                'kenaikan' => $operasi + array_sum($nilai['investasi']) + array_sum($nilai['pendanaan']),
                'kas_awal' => $kasAwal,
                'kas_akhir' => $kasAkhir,
            ];
        }

        return [
            'kolom' => $kolom,
            'susunan' => $susunan,
            'hasil' => $hasil,
            'cocok' => collect($hasil)->every(fn ($h) => $h['kas_awal'] + $h['kenaikan'] === $h['kas_akhir']),
        ];
    }

    /** Skor kinerja dari tabel persen minimal => skor di config. */
    public static function skor(float $persen, string $tabel): int
    {
        foreach (config("tjsl.{$tabel}") as $batas => $skor) {
            if ($persen >= $batas) {
                return $skor;
            }
        }

        return 0;
    }

    /**
     * Kinerja: tingkat pengembalian pinjaman (kolektibilitas tertimbang) dan efektivitas penyaluran dana.
     *
     * @return array<string, mixed>
     */
    public static function laporanKinerja(string $sampai): array
    {
        $akun = config('tjsl.akun');
        $posisi = self::daftarPosisi($sampai)->filter(fn ($b) => $b['posisi']['disalurkan'] && ! $b['posisi']['lunas']);

        $kolektibilitas = [];
        $total = 0;
        $timbang = 0;
        foreach (config('tjsl.kolektibilitas') as $nama => $aturan) {
            $saldo = $posisi->where('posisi.kolektibilitas', $nama)->sum('posisi.saldo_pokok');
            $nilaiTimbang = intdiv($saldo * $aturan['bobot'], 100);
            $kolektibilitas[] = ['nama' => $nama, 'saldo' => $saldo, 'bobot' => $aturan['bobot'], 'timbang' => $nilaiTimbang];
            $total += $saldo;
            $timbang += $nilaiTimbang;
        }
        $persenKolektibilitas = $total > 0 ? round($timbang / $total * 100, 2) : 0.0;

        $awalTahun = Carbon::parse($sampai)->startOfYear()->toDateString();
        $mutasi = self::mutasiSemuaAkun($awalTahun, $sampai);
        $kredit = fn ($kode) => ($mutasi[$kode]['kredit'] ?? 0) - ($mutasi[$kode]['debet'] ?? 0);
        $debet = fn ($kode) => ($mutasi[$kode]['debet'] ?? 0) - ($mutasi[$kode]['kredit'] ?? 0);

        $kodeKas = Akun::query()->where('kas', true)->pluck('kode')->all();
        $saldoAwal = array_sum(array_intersect_key(self::saldoSemuaAkun(Carbon::parse($awalTahun)->subDay()->toDateString()), array_flip($kodeKas)));
        $pengembalianPokok = self::sen(DB::table('jurnal_detail')->join('jurnal', 'jurnal.id', '=', 'jurnal_detail.id_jurnal')
            ->where('jurnal.jenis', 'Angsuran')->whereBetween('jurnal.tanggal', [$awalTahun, $sampai])
            ->where('jurnal_detail.kode_akun', $akun['piutang'])->sum(DB::raw('jurnal_detail.kredit - jurnal_detail.debet'))); // bersih dari pembalik koreksi
        $penyaluran = self::sen(DB::table('jurnal_detail')->join('jurnal', 'jurnal.id', '=', 'jurnal_detail.id_jurnal')
            ->where('jurnal.jenis', 'Penyaluran')->whereBetween('jurnal.tanggal', [$awalTahun, $sampai])
            ->where('jurnal_detail.kode_akun', $akun['piutang'])->sum('jurnal_detail.debet'));

        $tersedia = [
            ['Saldo Awal', $saldoAwal],
            ['Jasa Administrasi Pinjaman', $kredit($akun['pendapatan_jasa'])],
            ['Jasa Giro', $kredit($akun['jasa_giro'])],
            ['Pendapatan Lain (dikurangi beban administrasi)', $kredit($akun['pendapatan_lain']) - $debet($akun['beban_administrasi'])],
            ['Pengembalian Pinjaman Pokok', $pengembalianPokok],
        ];
        $disalurkan = [
            ['Penyaluran Pinjaman', $penyaluran],
            ['Dana Pembinaan Kemitraan', $debet($akun['dana_pembinaan'])],
        ];
        $jumlahTersedia = array_sum(array_column($tersedia, 1));
        $jumlahDisalurkan = array_sum(array_column($disalurkan, 1));
        $persenEfektivitas = $jumlahTersedia > 0 ? round($jumlahDisalurkan / $jumlahTersedia * 100, 2) : 0.0;

        return [
            'sampai' => $sampai,
            'kolektibilitas' => $kolektibilitas,
            'total_saldo' => $total,
            'total_timbang' => $timbang,
            'persen_kolektibilitas' => $persenKolektibilitas,
            'skor_kolektibilitas' => self::skor($persenKolektibilitas, 'skor_kolektibilitas'),
            'tersedia' => $tersedia,
            'jumlah_tersedia' => $jumlahTersedia,
            'disalurkan' => $disalurkan,
            'jumlah_disalurkan' => $jumlahDisalurkan,
            'persen_efektivitas' => $persenEfektivitas,
            'skor_efektivitas' => self::skor($persenEfektivitas, 'skor_efektivitas'),
        ];
    }

    /** Saldo akun per sektor usaha dari jurnal bernomor kontrak (sen, menurut posisi akun). */
    public static function saldoPerSektor(string $kodeAkun, string $sampai): array
    {
        $akun = Akun::find($kodeAkun);
        if (! $akun) {
            return [];
        }

        return DB::table('jurnal_detail')
            ->join('jurnal', 'jurnal.id', '=', 'jurnal_detail.id_jurnal')
            ->leftJoin('kontrak', 'kontrak.no_kontrak', '=', 'jurnal.no_kontrak')
            ->where('jurnal_detail.kode_akun', $kodeAkun)
            ->where('jurnal.tanggal', '<=', $sampai)
            ->groupBy('kontrak.sektor')
            ->selectRaw('kontrak.sektor, SUM(debet) as debet, SUM(kredit) as kredit')
            ->get()
            ->mapWithKeys(function ($b) use ($akun) {
                $selisih = self::sen($b->debet) - self::sen($b->kredit);

                return ['Sektor '.($b->sektor ?? 'Lain-lain') => $akun->posisi === 'D' ? $selisih : -$selisih];
            })->all();
    }

    /**
     * Catatan atas Laporan Keuangan: setiap pos dengan rincian (bank per rekening, piutang per sektor,
     * pendapatan dan beban per akun) per tanggal dan 31 Desember tahun lalu.
     *
     * @return array<string, mixed>
     */
    public static function laporanCalk(string $tanggal): array
    {
        $akun = config('tjsl.akun');
        $kolom = [$tanggal, self::akhirTahunLalu($tanggal)];
        $posisi = self::laporanPosisi($tanggal);
        $saldo = array_map(fn ($t) => self::saldoSemuaAkun($t), $kolom);
        $semuaAkun = Akun::query()->orderBy('kode')->get()->keyBy('kode');
        $tanda = fn (Akun $a) => (in_array($a->golongan, ['Aset Lancar', 'Aset Tetap', 'Aset Lain-lain'], true) ? $a->posisi === 'D' : $a->posisi === 'K') ? 1 : -1;
        $nilaiAkun = fn (Akun $a) => [($saldo[0][$a->kode] ?? 0) * $tanda($a), ($saldo[1][$a->kode] ?? 0) * $tanda($a)];

        $pos = [];
        $tambah = function (string $judul, array $rincian) use (&$pos) {
            $total = [array_sum(array_map(fn ($r) => $r[1][0], $rincian)), array_sum(array_map(fn ($r) => $r[1][1], $rincian))];
            if ($total[0] !== 0 || $total[1] !== 0 || $rincian !== []) {
                $pos[] = ['judul' => $judul, 'total' => $total, 'rincian' => $rincian];
            }
        };

        $kasAkun = $semuaAkun->filter(fn ($a) => $a->kas);
        $tambah('Kas', $kasAkun->where('kode', $akun['kas'])->map(fn ($a) => [$a->nama, $nilaiAkun($a)])->values()->all());
        $tambah('Bank', $kasAkun->where('kode', '!=', $akun['kas'])->map(fn ($a) => [$a->nama, $nilaiAkun($a)])->values()->all());

        $perSektor = function (string $kode) use ($kolom): array {
            $kini = self::saldoPerSektor($kode, $kolom[0]);
            $lalu = self::saldoPerSektor($kode, $kolom[1]);
            $sektor = array_unique([...array_keys($kini), ...array_keys($lalu)]);
            sort($sektor);

            return array_map(fn ($s) => [$s, [$kini[$s] ?? 0, $lalu[$s] ?? 0]], $sektor);
        };

        foreach ($semuaAkun as $a) {
            if ($a->kas || in_array($a->golongan, ['Aset Neto', 'Pendapatan', 'Beban'], true)) {
                continue;
            }
            $rincian = in_array($a->kode, [$akun['piutang'], $akun['piutang_bermasalah']], true)
                ? $perSektor($a->kode)
                : [[$a->nama, $nilaiAkun($a)]];
            if ($a->kode === $akun['penyisihan_piutang']) {
                $kini = self::penyisihanPerSektor($kolom[0]);
                $lalu = self::penyisihanPerSektor($kolom[1]);
                $sektor = array_unique([...array_keys($kini), ...array_keys($lalu)]);
                sort($sektor);
                if ($sektor !== []) {
                    $rincian = array_map(fn ($x) => ['Sektor '.$x, [-($kini[$x] ?? 0), -($lalu[$x] ?? 0)]], $sektor);
                }
            }
            $tambah($a->nama, $rincian);
        }

        $aktivitas = self::laporanAktivitas(Carbon::parse($tanggal)->startOfMonth()->toDateString(), $tanggal);
        $hasilUsaha = [
            ['judul' => 'Aset Neto Awal Periode', 'total' => [$aktivitas['aset_neto_awal'][1], $aktivitas['aset_neto_awal'][2]], 'rincian' => []],
            ['judul' => 'Pendapatan', 'total' => [$aktivitas['jumlah_pendapatan'][1], $aktivitas['jumlah_pendapatan'][2]],
                'rincian' => array_map(fn ($b) => [$b['nama'], [$b['nilai'][1], $b['nilai'][2]]], $aktivitas['pendapatan'])],
            ['judul' => 'Beban', 'total' => [$aktivitas['jumlah_beban'][1], $aktivitas['jumlah_beban'][2]],
                'rincian' => array_map(fn ($b) => [$b['nama'], [$b['nilai'][1], $b['nilai'][2]]], array_filter($aktivitas['beban'], fn ($b) => $b['nilai'][1] !== 0 || $b['nilai'][2] !== 0))],
        ];

        return ['kolom' => $kolom, 'pos' => $pos, 'hasil_usaha' => $hasilUsaha, 'aset_neto' => $posisi['aset_neto']];
    }

    /** Periode laporan bulanan/triwulan: [dari, sampai, judul]. */
    public static function periodeLaporan(string $jenis, int $tahun, int $nomor): array
    {
        if ($jenis === 'triwulan') {
            $awal = Carbon::create($tahun, ($nomor - 1) * 3 + 1, 1);

            return [$awal->toDateString(), $awal->copy()->addMonths(2)->endOfMonth()->toDateString(), 'Triwulan '.['I', 'II', 'III', 'IV'][$nomor - 1].' '.$tahun];
        }
        $awal = Carbon::create($tahun, $nomor, 1);

        return [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString(), self::tanggal($awal, 'F Y')];
    }

    /* =========================================================
     |  PENYISIHAN PIUTANG (kertas kerja aging)
     * ========================================================= */

    /** Saldo alokasi penyisihan per sektor (sen) dari hasil kertas kerja terakhir s.d. tanggal. */
    public static function penyisihanPerSektor(string $tanggal): array
    {
        $terakhir = Penyisihan::query()->where('tanggal', '<=', $tanggal)->max('tanggal');
        if (! $terakhir) {
            return [];
        }

        return Penyisihan::query()->whereDate('tanggal', $terakhir)->get()
            ->mapWithKeys(fn (Penyisihan $p) => [$p->sektor => self::sen($p->nilai)])->all();
    }

    /**
     * Simpan hasil kertas kerja: saldo penyisihan seharusnya per sektor. Selisih dengan saldo
     * akun Alokasi Penyisihan saat ini dijurnal otomatis.
     *
     * @param  array<string, int>  $nilaiSektor  sektor => sen
     */
    public static function simpanPenyisihan(string $tanggal, array $nilaiSektor, ?User $pengguna): ?Jurnal
    {
        $akun = config('tjsl.akun');

        return DB::transaction(function () use ($tanggal, $nilaiSektor, $pengguna, $akun) {
            $saldoSaatIni = self::saldoSemuaAkun($tanggal)[$akun['penyisihan_piutang']] ?? 0;
            $target = array_sum($nilaiSektor);
            $selisih = $target - $saldoSaatIni;

            $jurnal = null;
            if ($selisih !== 0) {
                $jurnal = self::simpanJurnal([
                    'tanggal' => $tanggal,
                    'jenis' => 'Penyisihan',
                    'keterangan' => 'Penyesuaian alokasi penyisihan piutang Mitra Binaan per '.self::tanggal($tanggal, 'd/m/Y').' (kertas kerja aging)',
                    'otomatis' => true,
                ], $selisih > 0
                    ? [[$akun['beban_penyisihan'], $selisih, 0], [$akun['penyisihan_piutang'], 0, $selisih]]
                    : [[$akun['penyisihan_piutang'], -$selisih, 0], [$akun['beban_penyisihan'], 0, -$selisih]],
                    $pengguna);
            }

            Penyisihan::query()->whereDate('tanggal', $tanggal)->delete();
            foreach ($nilaiSektor as $sektor => $nilai) {
                Penyisihan::create(['tanggal' => $tanggal, 'sektor' => $sektor, 'nilai' => self::desimal($nilai),
                    'id_jurnal' => $jurnal?->id, 'dibuat_oleh' => $pengguna?->id]);
            }

            return $jurnal;
        });
    }

    /* =========================================================
     |  EKSPOR EXCEL
     * ========================================================= */

    /** Sen ke rupiah (angka desimal) untuk sel Excel. */
    public static function rp(int $sen): float
    {
        return $sen / 100;
    }

    /**
     * Buat file Excel dari satu atau beberapa lembar.
     * Setiap lembar: ['nama' => ..., 'judul' => [baris judul], 'kolom' => [kepala kolom],
     * 'baris' => [[sel...] atau ['sel' => [...], 'gaya' => 'jumlah'|'total'|'kelompok']], 'lebar' => [..]].
     * Angka diberi format ribuan; teks yang diawali "=" menjadi rumus Excel.
     *
     * @param  array<int, array<string, mixed>>  $lembar
     */
    public static function excel(string $namaFile, array $lembar): StreamedResponse
    {
        $buku = new Spreadsheet();
        $buku->removeSheetByIndex(0);
        $buku->getProperties()->setCreator('SI TJSL PT INTI')->setTitle($namaFile);

        foreach ($lembar as $isi) {
            $sheet = $buku->createSheet();
            $sheet->setTitle(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', $isi['nama']), 0, 31));
            $baris = 1;
            $jumlahKolom = max(1, count($isi['kolom'] ?? []), ...array_map(fn ($b) => count($b['sel'] ?? $b), $isi['baris'] ?: [[]]));
            $kolomAkhir = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($jumlahKolom);

            foreach ($isi['judul'] ?? [] as $i => $judul) {
                $sheet->setCellValueExplicit("A{$baris}", $judul, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet->mergeCells("A{$baris}:{$kolomAkhir}{$baris}");
                $sheet->getStyle("A{$baris}")->getFont()->setBold(true)->setSize($i === 0 ? 13 : 11);
                $baris++;
            }
            if (! empty($isi['judul'])) {
                $baris++;
            }

            if (! empty($isi['kolom'])) {
                foreach (array_values($isi['kolom']) as $k => $nilai) {
                    $sheet->setCellValueExplicit(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($k + 1).$baris, (string) $nilai, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
                $gaya = $sheet->getStyle("A{$baris}:{$kolomAkhir}{$baris}");
                $gaya->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
                $gaya->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('172B66');
                $gaya->getAlignment()->setWrapText(true)->setVertical('center');
                $sheet->freezePane('A'.($baris + 1));
                $baris++;
            }

            foreach ($isi['baris'] as $b) {
                $sel = $b['sel'] ?? $b;
                foreach (array_values($sel) as $k => $nilai) {
                    $alamat = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($k + 1).$baris;
                    if (is_string($nilai) && ! str_starts_with($nilai, '=')) {
                        $sheet->setCellValueExplicit($alamat, $nilai, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    } elseif ($nilai !== null) {
                        $sheet->setCellValue($alamat, $nilai);
                    }
                }
                $gaya = $b['gaya'] ?? null;
                if ($gaya) {
                    $rentang = $sheet->getStyle("A{$baris}:{$kolomAkhir}{$baris}");
                    $rentang->getFont()->setBold(true);
                    $warna = ['kelompok' => 'E4E9F5', 'jumlah' => 'F1F5F9', 'total' => 'D9DFF0', 'isian' => 'FFF7D6'][$gaya] ?? null;
                    if ($warna) {
                        $rentang->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($warna);
                    }
                }
                $baris++;
            }

            $sheet->getStyle("A1:{$kolomAkhir}{$baris}")->getNumberFormat()->setFormatCode('#,##0;-#,##0;0');
            foreach (range(1, $jumlahKolom) as $k) {
                $huruf = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($k);
                $lebar = $isi['lebar'][$k - 1] ?? null;
                $lebar ? $sheet->getColumnDimension($huruf)->setWidth($lebar) : $sheet->getColumnDimension($huruf)->setAutoSize(true);
            }
            foreach ($isi['format'] ?? [] as $rentang => $kode) {
                $sheet->getStyle($rentang)->getNumberFormat()->setFormatCode($kode);
            }
        }

        $buku->setActiveSheetIndex(0);
        $nama = preg_replace('/[^A-Za-z0-9 ._-]/', '', $namaFile).'.xlsx';

        return response()->streamDownload(function () use ($buku) {
            (new Xlsx($buku))->save('php://output');
        }, $nama, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /* =========================================================
     |  LAIN-LAIN
     * ========================================================= */

    public static function nomorProposal(string $tanggal): string
    {
        $awalan = 'PRP-'.Carbon::parse($tanggal)->format('Y').'-';
        $terakhir = Proposal::query()->where('nomor', 'like', $awalan.'%')->lockForUpdate()->max('nomor');

        return $awalan.str_pad((string) ($terakhir ? (int) substr($terakhir, -3) + 1 : 1), 3, '0', STR_PAD_LEFT);
    }

    /** Daftar kabupaten/kota untuk pilihan (provinsi => kabupaten). */
    public static function pilihanWilayah(): array
    {
        return config('tjsl.wilayah');
    }

    /** Pilihan akun untuk form: kode => "kode · nama". */
    public static function pilihanAkun(): array
    {
        return Akun::query()->aktif()->orderBy('kode')->get()
            ->mapWithKeys(fn (Akun $a) => [$a->kode => $a->kode.' · '.$a->nama])->all();
    }

    /**
     * Menu sidebar menurut peran. Kelompok: Utama, Master Data, Transaksi, Kritik & Saran, Laporan.
     *
     * @return array<string, array<int, array{0:string, 1:string, 2:string}>>  judul => [label, route, ikon]
     */
    public static function menu(User $pengguna): array
    {
        $ops = $pengguna->punyaPeran(User::OPERASIONAL);
        $akt = $pengguna->punyaPeran(User::AKUNTANSI);
        $mgr = $pengguna->punyaPeran(User::MANAGER);
        $adm = $pengguna->punyaPeran(User::ADMIN);

        $laporan = [
            ['Jurnal Umum', 'jurnal', 'buku'],
            ['Buku Besar', 'buku-besar', 'rekap'],
            ['Neraca Saldo', 'neraca-saldo', 'timbangan'],
            ['Posisi Keuangan', 'laporan.posisi', 'gedung'],
            ['Aktivitas', 'laporan.aktivitas', 'tren'],
            ['Arus Kas', 'laporan.arus-kas', 'panah'],
            ['Kinerja', 'laporan.kinerja', 'target'],
            ['CALK', 'laporan.calk', 'dokumen'],
            ['Laporan Kolektibilitas', 'laporan.kolektibilitas', 'grafik'],
            ['Kartu Piutang', 'kartu-piutang', 'kartu'],
        ];

        // Manager: dashboard ringkasan dan laporan saja (hanya lihat)
        if ($mgr) {
            return [
                'Utama' => [['Dashboard', 'dashboard', 'beranda']],
                'Laporan' => [...$laporan, ['Rekap Penerimaan', 'rekap-penerimaan', 'uang']],
            ];
        }

        $menu = ['Utama' => [['Dashboard', 'dashboard', 'beranda']]];

        if ($adm) {
            $menu['Master Data'] = [['Pengguna Tim TJSL', 'pengguna', 'pengguna'], ['Akun Mitra Binaan', 'akun-mitra', 'kunci']];
            $menu['Kritik & Saran'] = [['Kritik & Saran', 'kritik-saran', 'pesan']];

            return $menu;
        }

        // Urutan mengikuti alur proses bisnis: Proposal → Survei → Kontrak → Jaminan → Mitra Binaan → Akun Mitra → COA
        $menu['Master Data'] = array_values(array_filter([
            ['Proposal', 'proposal', 'dokumen'],
            ['Survei', 'survei', 'survei'],
            ['Kontrak', 'kontrak', 'kontrak'],
            ['Jaminan', 'jaminan', 'kunci'],
            ['Mitra Binaan', 'mitra', 'pengguna'],
            ['Akun Mitra Binaan', 'akun-mitra', 'kunci'],
            ['Daftar Akun (COA)', 'akun', 'daftar'],
        ]));

        // Penyaluran Dana dicatat setelah dana benar-benar ditransfer ke Mitra Binaan
        $menu['Transaksi'] = [
            ['Penyaluran Dana', 'penyaluran', 'kirim'],
            ['Entry Cicilan', 'cicilan', 'uang'],
            ['Verifikasi Konfirmasi', 'verifikasi', 'centang'],
            ['Rekap Penerimaan', 'rekap-penerimaan', 'uang'],
            ['Kolektibilitas', 'kolektibilitas', 'grafik'],
            ['Tunggakan & Surat Tagih', 'tagihan', 'surat'],
        ];

        $menu['Laporan'] = $laporan;

        // Kritik & Saran selalu paling bawah, tepat di bawah kelompok Laporan
        $menu['Kritik & Saran'] = [['Kritik & Saran', 'kritik-saran', 'pesan']];

        return $menu;
    }
}
