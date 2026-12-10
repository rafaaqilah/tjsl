<?php

namespace App\Http\Requests\Tjsl;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Terima konfirmasi: Staf Operasional memilih kontrak dan mencatat referensi mutasi VA
 * (PRD Temuan 1 dan 2). Nominal tidak diketik ulang; nominal angsuran = nominal konfirmasi.
 */
class TerimaKonfirmasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('verifikasi', $this->route('konfirmasi')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'no_kontrak' => ['required', 'string', 'exists:kontrak_pinjaman,no_kontrak'],
            'referensi_mutasi' => ['required', 'string', 'max:100'],
            'tanggal_mutasi' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'no_kontrak' => 'kontrak',
            'referensi_mutasi' => 'nomor referensi mutasi VA',
            'tanggal_mutasi' => 'tanggal mutasi VA',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'referensi_mutasi' => trim((string) $this->input('referensi_mutasi')),
        ]);
    }
}
