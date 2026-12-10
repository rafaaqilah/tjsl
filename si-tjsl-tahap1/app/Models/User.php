<?php

namespace App\Models;

use App\Enums\Peran;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;
    use HasRoles;
    use Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    protected $guard_name = 'web';

    protected $fillable = [
        'id_mitra',
        'username',
        'nama',
        'email',
        'password',
        'aktif',
        'harus_ganti_password',
        'login_terakhir_pada',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'aktif' => 'boolean',
            'harus_ganti_password' => 'boolean',
            'login_terakhir_pada' => 'datetime',
        ];
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(MitraBinaan::class, 'id_mitra', 'id_mitra');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'id_user', 'id_user');
    }

    public function konfirmasiPembayaran(): HasMany
    {
        return $this->hasMany(KonfirmasiPembayaran::class, 'id_user', 'id_user');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function scopeBerperan(Builder $query, Peran $peran): Builder
    {
        return $query->role($peran->value);
    }

    public function peran(): ?Peran
    {
        $nama = $this->getRoleNames()->first();

        return $nama === null ? null : Peran::tryFrom($nama);
    }

    public function adalahMitra(): bool
    {
        return $this->hasRole(Peran::MitraBinaan->value);
    }

    public function adalahPetugasTjsl(): bool
    {
        return $this->hasAnyRole([
            Peran::StafOperasional->value,
            Peran::StafAkuntansi->value,
            Peran::Manager->value,
            Peran::Admin->value,
        ]);
    }

    public function jumlahNotifikasiBelumDibaca(): int
    {
        return $this->notifikasi()->belumDibaca()->count();
    }
}
