<?php

namespace App\Http\Requests\Tjsl;

use App\Enums\Peran;
use Illuminate\Foundation\Http\FormRequest;

class HitungKolektibilitasRequest extends FormRequest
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
            'tahun' => ['required', 'integer', 'min:2000', 'max:'.now()->year],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $tahun = (int) $this->input('tahun');
            $bulan = (int) $this->input('bulan');
            if ($tahun === now()->year && $bulan > now()->month) {
                $v->errors()->add('bulan', 'Kolektibilitas tidak dapat dihitung untuk bulan yang belum berjalan.');
            }
        });
    }
}
