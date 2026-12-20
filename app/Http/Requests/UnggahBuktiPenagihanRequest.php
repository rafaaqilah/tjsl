<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Unggah bukti untuk penagihan yang sudah tercatat (dipakai untuk surat tagih yang sudah terbit).
 * Total bukti per penagihan tetap maksimal 3 file.
 */
class UnggahBuktiPenagihanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dibatasi middleware route (Staf Operasional)
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $sisa = max(0, CatatPenagihanRequest::MAKS_FILE - $this->route('penagihan')->bukti()->count());

        return [
            'bukti' => ['required', 'array', 'max:'.$sisa],
            'bukti.*' => ['file', 'mimes:'.CatatPenagihanRequest::MIMES, 'max:'.CatatPenagihanRequest::MAKS_KB],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $sisa = max(0, CatatPenagihanRequest::MAKS_FILE - $this->route('penagihan')->bukti()->count());

        return ['bukti.max' => $sisa === 0
            ? 'Surat ini sudah memiliki '.CatatPenagihanRequest::MAKS_FILE.' file bukti (batas maksimal).'
            : 'Bukti yang bisa ditambahkan tinggal '.$sisa.' file (maksimal '.CatatPenagihanRequest::MAKS_FILE.' per surat).'] + CatatPenagihanRequest::pesanBukti();
    }
}
