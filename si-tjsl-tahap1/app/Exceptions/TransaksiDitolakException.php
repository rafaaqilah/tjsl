<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar bila aturan bisnis menolak sebuah transaksi (mis. konfirmasi sudah diverifikasi,
 * referensi mutasi sudah dipakai, jurnal tidak seimbang). Pesannya aman ditampilkan ke pengguna.
 */
class TransaksiDitolakException extends RuntimeException
{
}
