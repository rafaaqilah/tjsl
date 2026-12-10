<?php

namespace App\Http\Requests\Mitra;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Keputusan tetap: tanpa no_kontrak; bukti hanya jpg/png/pdf maks. 2 MB.
 * Validasi berlapis: ekstensi (mimes) DAN isi berkas (mimetypes) agar berkas
 * berekstensi .jpg yang isinya bukan gambar tetap ditolak.
 */
class KirimKonfirmasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->adalahMitra() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $mimes = implode(',', config('tjsl.bukti_pembayaran.mimes'));
        $mimetypes = implode(',', config('tjsl.bukti_pembayaran.mimetypes'));
        $maksKb = (int) config('tjsl.bukti_pembayaran.maks_kb');

        return [
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'jumlah' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:999999999999.99'],
            'pembayaran_bank' => ['required', 'string', 'max:100'],
            'bukti' => ['required', 'file', "mimes:{$mimes}", "mimetypes:{$mimetypes}", "max:{$maksKb}"],
            'token_kirim' => ['required', 'uuid'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tanggal' => 'tanggal transfer',
            'jumlah' => 'nominal transfer',
            'pembayaran_bank' => 'bank pengirim',
            'bukti' => 'bukti transfer',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal.before_or_equal' => 'Konfirmasi dikirim setelah membayar; tanggal transfer tidak boleh di masa depan.',
            'bukti.mimes' => 'Bukti transfer harus berformat JPG, PNG, atau PDF.',
            'bukti.mimetypes' => 'Isi berkas bukti transfer bukan JPG, PNG, atau PDF.',
            'bukti.max' => 'Ukuran bukti transfer maksimal 2 MB.',
            'token_kirim.*' => 'Formulir kedaluwarsa. Muat ulang halaman lalu kirim kembali.',
        ];
    }
}
