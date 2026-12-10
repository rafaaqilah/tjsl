<?php

namespace App\Http\Requests\Mitra;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KirimKritikSaranRequest extends FormRequest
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
        return [
            'jenis' => ['required', Rule::in(['Kritik', 'Saran'])],
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'jenis' => 'jenis',
            'judul' => 'judul',
            'isi' => 'isi pesan',
        ];
    }
}
