<?php

namespace App\Services;

use App\Enums\StatusVerifikasi;
use App\Exceptions\TransaksiDitolakException;
use App\Models\KonfirmasiPembayaran;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Mitra mengirim konfirmasi SETELAH membayar ke VA (keputusan tetap).
 *
 * Anti double-submit sisi server (pasangan dari tombol yang dinonaktifkan Alpine.js):
 * 1. token_kirim (UUID dari form) unik: kiriman ulang dengan token sama mengembalikan konfirmasi yang sama.
 * 2. Bila dua permintaan bersamaan lolos ke INSERT, unique index token_kirim menolak yang kedua;
 *    berkas yang sempat tersimpan dihapus dan konfirmasi pertama dikembalikan.
 * 3. Konfirmasi dengan tanggal + nominal yang sama yang masih Menunggu Verifikasi ditolak.
 *
 * Keputusan tetap: tidak ada no_kontrak. Pemilik diambil dari sesi (id_user -> id_mitra).
 */
class KonfirmasiPembayaranService
{
    public function __construct(private readonly NotifikasiService $notifikasi)
    {
    }

    /**
     * @param  array{tanggal:string, jumlah:string, pembayaran_bank:string, token_kirim:string}  $data
     */
    public function kirim(User $pengirim, array $data, UploadedFile $bukti): KonfirmasiPembayaran
    {
        if (! $pengirim->adalahMitra() || $pengirim->id_mitra === null) {
            throw new TransaksiDitolakException('Hanya akun Mitra Binaan yang dapat mengirim konfirmasi pembayaran.');
        }

        $ada = KonfirmasiPembayaran::query()->where('token_kirim', $data['token_kirim'])->first();
        if ($ada !== null) {
            return $this->pastikanMilik($ada, $pengirim);
        }

        $mitra = $pengirim->mitra()->firstOrFail();
        if (! $mitra->kontrakAktif()->exists()) {
            throw new TransaksiDitolakException('Anda tidak memiliki kontrak pinjaman aktif.');
        }

        $jumlah = number_format((float) $data['jumlah'], 2, '.', '');

        $kembar = KonfirmasiPembayaran::query()
            ->milikMitra($mitra->id_mitra)
            ->menungguVerifikasi()
            ->whereDate('tanggal', $data['tanggal'])
            ->where('jumlah', $jumlah)
            ->exists();
        if ($kembar) {
            throw new TransaksiDitolakException('Konfirmasi dengan tanggal dan nominal yang sama masih menunggu verifikasi.');
        }

        $disk = (string) config('tjsl.bukti_pembayaran.disk');
        $mime = (string) $bukti->getMimeType();
        $ekstensi = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'application/pdf' => 'pdf',
            default => throw new TransaksiDitolakException('Format bukti harus JPG, PNG, atau PDF.'),
        };

        $folder = substr($data['tanggal'], 0, 4).'/'.substr($data['tanggal'], 5, 2);
        $path = $bukti->storeAs($folder, Str::uuid().'.'.$ekstensi, ['disk' => $disk]);
        if ($path === false) {
            throw new TransaksiDitolakException('Bukti pembayaran gagal disimpan. Coba lagi.');
        }

        try {
            $konfirmasi = DB::transaction(function () use ($pengirim, $mitra, $data, $jumlah, $path, $mime, $bukti) {
                $konfirmasi = KonfirmasiPembayaran::create([
                    'id_mitra' => $mitra->id_mitra,
                    'id_user' => $pengirim->id_user,
                    'tanggal' => $data['tanggal'],
                    'jumlah' => $jumlah,
                    'pembayaran_bank' => $data['pembayaran_bank'],
                    'bukti_transfer' => $path,
                    'bukti_mime' => $mime,
                    'bukti_ukuran' => (int) $bukti->getSize(),
                    'token_kirim' => $data['token_kirim'],
                    'status_verifikasi' => StatusVerifikasi::MenungguVerifikasi->value,
                ]);

                $this->notifikasi->konfirmasiBaru($konfirmasi);

                return $konfirmasi;
            });
        } catch (QueryException $e) {
            Storage::disk($disk)->delete($path);

            $ada = KonfirmasiPembayaran::query()->where('token_kirim', $data['token_kirim'])->first();
            if ($ada !== null) {
                return $this->pastikanMilik($ada, $pengirim);
            }

            throw $e;
        }

        return $konfirmasi;
    }

    private function pastikanMilik(KonfirmasiPembayaran $konfirmasi, User $pengirim): KonfirmasiPembayaran
    {
        if ($konfirmasi->id_user !== $pengirim->id_user) {
            throw new TransaksiDitolakException('Token formulir tidak valid. Muat ulang halaman lalu kirim kembali.');
        }

        return $konfirmasi;
    }
}
