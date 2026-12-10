<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Login dengan username (mitra: kode kontrak; internal: username akun).
 * Maksimal 5 percobaan gagal per username + IP, lalu dikunci 60 detik (PRD Temuan 9).
 */
class LoginRequest extends FormRequest
{
    public const MAKS_PERCOBAAN = 5;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:255'],
            'ingat' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'username' => 'username',
            'password' => 'kata sandi',
        ];
    }

    public function authenticate(): void
    {
        $this->pastikanTidakTerkunci();

        $kredensial = [
            'username' => (string) $this->string('username')->trim(),
            'password' => (string) $this->string('password'),
            'aktif' => true,
        ];

        if (! Auth::attempt($kredensial, $this->boolean('ingat'))) {
            RateLimiter::hit($this->kunciPembatas(), 60);

            throw ValidationException::withMessages([
                'username' => 'Username atau kata sandi salah, atau akun tidak aktif.',
            ]);
        }

        RateLimiter::clear($this->kunciPembatas());
    }

    public function pastikanTidakTerkunci(): void
    {
        if (! RateLimiter::tooManyAttempts($this->kunciPembatas(), self::MAKS_PERCOBAAN)) {
            return;
        }

        event(new Lockout($this));

        $detik = RateLimiter::availableIn($this->kunciPembatas());

        throw ValidationException::withMessages([
            'username' => "Terlalu banyak percobaan login. Coba lagi dalam {$detik} detik.",
        ]);
    }

    public function kunciPembatas(): string
    {
        return Str::transliterate(Str::lower((string) $this->string('username')->trim()).'|'.$this->ip());
    }
}
