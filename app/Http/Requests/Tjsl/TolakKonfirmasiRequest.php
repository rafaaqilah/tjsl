<?php

namespace App\Http\Requests\Tjsl;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Alasan wajib bila ditolak (konteks proyek).
 */
class TolakKonfirmasiRequest extends FormRequest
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
            'alasan_penolakan' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'alasan_penolakan' => 'alasan penolakan',
        ];
    }
}
