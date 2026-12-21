<?php

namespace App\Http\Requests;

use App\Http\Controllers\CicilanController;
use App\Models\Jurnal;
use App\Models\Konfirmasi;
use App\Models\Kontrak;
use App\Support\Fungsi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validasi Entry Cicilan (angsuran biasa dan koreksi).
 * Pesan kesalahan berbahasa Indonesia dan ditampilkan di bawah isian masing-masing.
 */
class SimpanCicilanRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Hanya pengguna Unit TJSL yang mencatat cicilan (Mitra Binaan tidak boleh)
        return (bool) $this->user()?->punyaPeran('Staf Operasional', 'Staf Akuntansi');
    }

    public function rules(): array
    {
        $koreksi = $this->input('bayar') === 'Koreksi';
        $bank = in_array($this->input('pb'), ['BRI', 'Mandiri'], true);

        return [
            'token' => ['required', 'uuid'],
            'no_kontrak' => ['required', 'string', 'exists:kontrak,no_kontrak'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'no_angsuran' => ['required', 'integer', 'min:1', 'max:999'],
            'jumlah' => ['required', 'string', 'max:30'],
            'manual' => ['nullable', 'boolean'],
            'pokok' => ['nullable', 'required_if:manual,1', 'string', 'max:30'],
            'jasa' => ['nullable', 'required_if:manual,1', 'string', 'max:30'],
            'bayar' => ['required', Rule::in(['Angsuran', 'Koreksi'])],
            'pb' => ['required', Rule::in(array_keys(CicilanController::PB))],
            'no_referensi' => [$bank ? 'required' : 'nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9\/\-\.\s]+$/'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'id_koreksi' => $koreksi ? ['required', 'integer', 'exists:jurnal,id'] : ['nullable', 'prohibited'],
            'alasan' => $koreksi ? ['required', 'string', 'min:10', 'max:200'] : ['nullable', 'string', 'max:200'],
            'id_konfirmasi' => ['nullable', 'integer', 'exists:konfirmasi,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'token.required' => 'Formulir kedaluwarsa, muat ulang halaman lalu coba lagi.',
            'token.uuid' => 'Formulir kedaluwarsa, muat ulang halaman lalu coba lagi.',
            'no_kontrak.required' => 'Pilih Mitra Binaan terlebih dahulu.',
            'no_kontrak.exists' => 'Nomor kontrak tidak ditemukan.',
            'tanggal.required' => 'Tanggal bayar wajib diisi.',
            'tanggal.date' => 'Tanggal bayar tidak valid.',
            'tanggal.before_or_equal' => 'Tanggal bayar tidak boleh melewati hari ini.',
            'no_angsuran.required' => 'Nomor angsuran wajib diisi.',
            'no_angsuran.integer' => 'Nomor angsuran harus berupa angka.',
            'no_angsuran.min' => 'Nomor angsuran minimal 1.',
            'no_angsuran.max' => 'Nomor angsuran terlalu besar.',
            'jumlah.required' => 'Jumlah dibayar wajib diisi.',
            'jumlah.max' => 'Jumlah dibayar terlalu panjang.',
            'pokok.required_if' => 'Pokok wajib diisi bila pokok dan jasa diatur sendiri.',
            'jasa.required_if' => 'Jasa wajib diisi bila pokok dan jasa diatur sendiri.',
            'bayar.required' => 'Pilih jenis bayar: Angsuran atau Koreksi.',
            'bayar.in' => 'Jenis bayar harus Angsuran atau Koreksi.',
            'pb.required' => 'Pilih penerimaan (PB): BRI, Mandiri, atau Kas.',
            'pb.in' => 'Penerimaan (PB) harus BRI, Mandiri, atau Kas.',
            'no_referensi.required' => 'No. referensi/mutasi bank wajib diisi untuk penerimaan lewat bank.',
            'no_referensi.max' => 'No. referensi/mutasi bank maksimal 60 karakter.',
            'no_referensi.regex' => 'No. referensi/mutasi bank hanya boleh huruf, angka, spasi, titik, garis miring, dan tanda hubung.',
            'keterangan.max' => 'Keterangan maksimal 255 karakter.',
            'id_koreksi.required' => 'Pilih cicilan yang akan dikoreksi.',
            'id_koreksi.exists' => 'Cicilan yang dikoreksi tidak ditemukan.',
            'id_koreksi.prohibited' => 'Cicilan yang dikoreksi hanya diisi bila jenis bayar Koreksi.',
            'alasan.required' => 'Alasan koreksi wajib diisi.',
            'alasan.min' => 'Alasan koreksi minimal 10 karakter.',
            'alasan.max' => 'Alasan koreksi maksimal 200 karakter.',
            'id_konfirmasi.exists' => 'Konfirmasi pembayaran tidak ditemukan.',
        ];
    }

    /** Pemeriksaan yang butuh data: jumlah, pokok/jasa manual, nomor angsuran, no. referensi unik, koreksi, konfirmasi. */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $kontrak = Kontrak::find($this->input('no_kontrak'));

            $jumlah = Fungsi::sen($this->input('jumlah'));
            if ($jumlah <= 0) {
                $validator->errors()->add('jumlah', 'Jumlah dibayar harus lebih dari nol.');
            }
            if ($this->boolean('manual') && Fungsi::sen($this->input('pokok')) + Fungsi::sen($this->input('jasa')) > $jumlah) {
                $validator->errors()->add('pokok', 'Pokok + jasa melebihi jumlah dibayar.');
            }
            if ((int) $this->input('no_angsuran') > max(1, (int) $kontrak->lama_bulan)) {
                $validator->errors()->add('no_angsuran', "Nomor angsuran maksimal {$kontrak->lama_bulan} (lama pinjaman).");
            }

            // Cicilan yang dikoreksi harus cicilan kontrak ini yang belum pernah dikoreksi
            $lama = $this->input('bayar') === 'Koreksi' ? Jurnal::find($this->integer('id_koreksi')) : null;
            if ($lama) {
                if ($lama->jenis !== 'Angsuran' || $lama->no_kontrak !== $kontrak->no_kontrak || $lama->bayar === 'Pembalik') {
                    $validator->errors()->add('id_koreksi', 'Cicilan yang dipilih bukan cicilan kontrak ini.');
                } elseif ($lama->pembalik()->exists()) {
                    $validator->errors()->add('id_koreksi', "Cicilan {$lama->no_bukti} sudah pernah dikoreksi.");
                }
            }

            // No. referensi/mutasi bank tidak boleh dipakai dua kali (kecuali dipakai lagi oleh koreksinya sendiri)
            $ref = trim((string) $this->input('no_referensi'));
            if ($ref !== '') {
                $dipakai = Jurnal::query()
                    ->where(fn ($q) => $q->where('no_referensi', $ref)->orWhere('referensi', 'mutasi:'.$ref))
                    ->where(fn ($q) => $q->whereNull('bayar')->orWhere('bayar', '!=', 'Pembalik'))
                    ->when($lama, fn ($q) => $q->whereKeyNot($lama->id))
                    ->first();
                if ($dipakai) {
                    $validator->errors()->add('no_referensi', "No. referensi ini sudah dicatat pada {$dipakai->no_bukti} ({$dipakai->no_kontrak}, ".Fungsi::tanggal($dipakai->tanggal).').');
                }
            }

            // Konfirmasi dari Portal Mitra: harus milik kontrak ini dan masih menunggu
            if ($this->filled('id_konfirmasi')) {
                $konfirmasi = Konfirmasi::with('pengguna')->find($this->integer('id_konfirmasi'));
                if (! $this->user()->punyaPeran('Staf Operasional')) {
                    $validator->errors()->add('id_konfirmasi', 'Konfirmasi pembayaran mitra hanya bisa diterima oleh Staf Operasional.');
                } elseif ($this->input('bayar') !== 'Angsuran') {
                    $validator->errors()->add('id_konfirmasi', 'Konfirmasi pembayaran hanya bisa dipakai untuk jenis bayar Angsuran.');
                } elseif ($konfirmasi->pengguna?->no_kontrak !== $kontrak->no_kontrak) {
                    $validator->errors()->add('id_konfirmasi', 'Konfirmasi pembayaran ini bukan milik kontrak yang dipilih.');
                } elseif ($konfirmasi->status !== 'Menunggu') {
                    $validator->errors()->add('id_konfirmasi', 'Konfirmasi pembayaran ini sudah diproses.');
                }
            }
        }];
    }
}
