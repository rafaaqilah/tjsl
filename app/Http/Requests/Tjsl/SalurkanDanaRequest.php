<?php

namespace App\Http\Requests\Tjsl;

use App\Enums\Peran;
use Illuminate\Foundation\Http\FormRequest;

class SalurkanDanaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(Peran::StafAkuntansi->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'no_kontrak' => ['required', 'string', 'exists:kontrak_pinjaman,no_kontrak'],
            'tanggal_transfer' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'jumlah' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:999999999999.99'],
            'bank_tujuan' => ['required', 'string', 'max:100'],
            'no_rekening' => ['required', 'string', 'max:50'],
            'atas_nama' => ['required', 'string', 'max:150'],
            'no_bg' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'no_kontrak' => 'kontrak',
            'tanggal_transfer' => 'tanggal transfer',
            'jumlah' => 'jumlah penyaluran',
            'bank_tujuan' => 'bank tujuan',
            'no_rekening' => 'nomor rekening',
            'atas_nama' => 'atas nama',
            'no_bg' => 'nomor BG',
        ];
    }
}
