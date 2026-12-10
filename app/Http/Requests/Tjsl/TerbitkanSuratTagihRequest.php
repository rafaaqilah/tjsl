<?php

namespace App\Http\Requests\Tjsl;

use App\Enums\Peran;
use Illuminate\Foundation\Http\FormRequest;

class TerbitkanSuratTagihRequest extends FormRequest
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
            'id_kolektibilitas' => ['required', 'integer', 'exists:kolektibilitas,id_kolektibilitas'],
            'no_surat' => ['required', 'string', 'max:50', 'unique:surat_tagih,no_surat'],
            'tanggal_surat' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'id_kolektibilitas' => 'data kolektibilitas',
            'no_surat' => 'nomor surat',
            'tanggal_surat' => 'tanggal surat',
        ];
    }
}
