<?php

namespace App\Http\Requests\Tjsl;

use App\Enums\Peran;
use Illuminate\Foundation\Http\FormRequest;

class TanggapiKritikSaranRequest extends FormRequest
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
            'tanggapan' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }
}
