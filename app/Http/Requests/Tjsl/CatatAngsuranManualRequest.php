<?php

namespace App\Http\Requests\Tjsl;

use App\Enums\Peran;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Jalur manual (PRD Temuan 3): transfer VA yang masuk tanpa konfirmasi mitra.
 * Referensi mutasi wajib dan unik agar tidak bisa tercatat dua kali.
 */
class CatatAngsuranManualRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(Peran::StafOperasional->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'no_kontrak' => ['required', 'string', 'exists:kontrak_pinjaman,no_kontrak'],
            'nominal' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:999999999999.99'],
            'tanggal_mutasi' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'referensi_mutasi' => ['required', 'string', 'max:100', 'unique:angsuran,referensi_mutasi'],
            'pembayaran_bank' => ['nullable', 'string', 'max:100'],
            'keterangan' => ['required', 'string', 'min:10', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'no_kontrak' => 'kontrak',
            'nominal' => 'nominal',
            'tanggal_mutasi' => 'tanggal mutasi VA',
            'referensi_mutasi' => 'nomor referensi mutasi VA',
            'pembayaran_bank' => 'bank pengirim',
            'keterangan' => 'keterangan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'referensi_mutasi.unique' => 'Referensi mutasi ini sudah dipakai untuk angsuran lain.',
            'keterangan.required' => 'Jelaskan mengapa angsuran dicatat tanpa konfirmasi mitra.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'referensi_mutasi' => trim((string) $this->input('referensi_mutasi')),
        ]);
    }
}
