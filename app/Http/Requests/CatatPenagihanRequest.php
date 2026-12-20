<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi form "Catat Penagihan" (WhatsApp, telepon, kunjungan) beserta bukti penagihan.
 * Bukti wajib untuk Kunjungan; opsional untuk WhatsApp dan Telepon. Maks. 3 file, jpg/jpeg/png/pdf, 2 MB per file.
 */
class CatatPenagihanRequest extends FormRequest
{
    public const MAKS_FILE = 3;

    public const MAKS_KB = 2048;

    public const MIMES = 'jpg,jpeg,png,pdf';

    public function authorize(): bool
    {
        return true; // hak akses sudah dibatasi middleware route (Staf Operasional)
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'no_kontrak' => ['required', 'exists:kontrak,no_kontrak'],
            'cara' => ['required', Rule::in(['WhatsApp', 'Telepon', 'Kunjungan'])],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'hasil' => ['nullable', 'string', 'max:255'],
            'janji_bayar' => ['nullable', 'date', 'after_or_equal:tanggal'],
            'bukti' => ['nullable', 'required_if:cara,Kunjungan', 'array', 'max:'.self::MAKS_FILE],
            'bukti.*' => ['file', 'mimes:'.self::MIMES, 'max:'.self::MAKS_KB],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return self::pesanBukti() + [
            'no_kontrak.required' => 'Kontrak wajib dipilih.',
            'no_kontrak.exists' => 'Kontrak tidak ditemukan.',
            'cara.required' => 'Cara penagihan wajib dipilih.',
            'cara.in' => 'Cara penagihan tidak dikenal.',
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh melewati hari ini.',
            'hasil.max' => 'Hasil / tanggapan paling banyak 255 karakter.',
            'janji_bayar.after_or_equal' => 'Janji bayar tidak boleh sebelum tanggal penagihan.',
            'bukti.required_if' => 'Bukti penagihan wajib diunggah untuk kunjungan (foto kunjungan atau berita acara).',
        ];
    }

    /** Pesan bukti yang dipakai bersama oleh form unggah bukti surat tagih. */
    public static function pesanBukti(): array
    {
        return [
            'bukti.required' => 'Bukti penagihan wajib diunggah.',
            'bukti.array' => 'Bukti penagihan tidak valid.',
            'bukti.max' => 'Bukti penagihan paling banyak '.self::MAKS_FILE.' file.',
            'bukti.*.file' => 'File bukti gagal diunggah. Coba pilih ulang filenya.',
            'bukti.*.uploaded' => 'File bukti gagal diunggah (ukuran maksimal 2 MB).',
            'bukti.*.mimes' => 'Format bukti harus JPG, JPEG, PNG, atau PDF.',
            'bukti.*.max' => 'Ukuran tiap file bukti maksimal 2 MB.',
        ];
    }
}
