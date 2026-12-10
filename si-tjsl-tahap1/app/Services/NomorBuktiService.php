<?php

namespace App\Services;

use App\Models\JurnalUmum;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Penomoran bukti jurnal: PREFIX-YYYYMM-#### (ILUSTRASI, lihat config/tjsl.php).
 * Wajib dipanggil di dalam transaksi database: baris terakhir dikunci (lockForUpdate)
 * agar dua pencatatan bersamaan tidak mendapat nomor yang sama.
 */
class NomorBuktiService
{
    public function berikutnya(string $jenis, string $tanggal): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('NomorBuktiService::berikutnya harus dipanggil di dalam DB::transaction.');
        }

        $prefix = config("tjsl.nomor_bukti.{$jenis}");
        if (! is_string($prefix) || $prefix === '') {
            throw new LogicException("Prefix nomor bukti untuk jenis {$jenis} belum diatur.");
        }

        $panjang = (int) config('tjsl.nomor_bukti.panjang_urut', 4);
        $awalan = $prefix.'-'.Carbon::parse($tanggal)->format('Ym').'-';

        $terakhir = JurnalUmum::query()
            ->where('no_bukti', 'like', $awalan.'%')
            ->orderByDesc('no_bukti')
            ->lockForUpdate()
            ->value('no_bukti');

        $urut = $terakhir === null ? 1 : ((int) substr($terakhir, strlen($awalan))) + 1;

        return $awalan.str_pad((string) $urut, $panjang, '0', STR_PAD_LEFT);
    }
}
