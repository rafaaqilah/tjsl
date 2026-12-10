<?php

namespace App\Http\Requests\Tjsl;

use App\Enums\Peran;
use App\Enums\StatusKolektibilitas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Staf Akuntansi menetapkan status; alasan wajib bila berbeda dari hasil hitung sistem (PRD Temuan 7).
 */
class TetapkanKolektibilitasRequest extends FormRequest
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
        $kolek = $this->route('kolektibilitas');
        $sistem = $kolek?->status_sistem?->value;

        return [
            'status_kolek' => ['required', Rule::enum(StatusKolektibilitas::class)],
            'alasan_penetapan' => [
                Rule::requiredIf(fn () => $this->input('status_kolek') !== $sistem),
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'alasan_penetapan.required' => 'Alasan wajib diisi bila status berbeda dari hasil hitung sistem.',
        ];
    }
}
