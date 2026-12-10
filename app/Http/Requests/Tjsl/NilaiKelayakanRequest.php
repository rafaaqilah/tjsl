<?php

namespace App\Http\Requests\Tjsl;

use App\Enums\Peran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Penilaian kelayakan oleh Manager (PRD Temuan 8: satu-satunya aksi tulis Manager,
 * menunggu konfirmasi pengguna).
 */
class NilaiKelayakanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(Peran::Manager->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'hasil_kelayakan' => ['required', Rule::in(['Layak', 'Tidak Layak'])],
            'catatan_kelayakan' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'hasil_kelayakan' => 'hasil penilaian',
            'catatan_kelayakan' => 'catatan penilaian',
        ];
    }
}
