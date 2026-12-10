<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MitraBinaan extends Model
{
    protected $table = 'mitra_binaan';

    protected $primaryKey = 'id_mitra';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id_mitra',
        'nama_pemilik',
        'nama_perusahaan',
        'alamat_rumah',
        'alamat_usaha',
        'lokasi',
        'sektor_usaha',
        'no_telp',
        'no_ktp',
        'mulai_usaha',
        'status_binaan',
    ];

    protected function casts(): array
    {
        return [
            'mulai_usaha' => 'date',
        ];
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'id_mitra', 'id_mitra');
    }

    public function proposal(): HasMany
    {
        return $this->hasMany(Proposal::class, 'id_mitra', 'id_mitra');
    }

    public function kontrak(): HasMany
    {
        return $this->hasMany(KontrakPinjaman::class, 'id_mitra', 'id_mitra');
    }

    public function konfirmasiPembayaran(): HasMany
    {
        return $this->hasMany(KonfirmasiPembayaran::class, 'id_mitra', 'id_mitra');
    }

    public function kritikSaran(): HasMany
    {
        return $this->hasMany(KritikSaran::class, 'id_mitra', 'id_mitra');
    }

    /**
     * Kontrak aktif milik mitra. Bila satu akun selalu satu kontrak aktif (PRD Temuan 1),
     * hasilnya tepat satu baris.
     */
    public function kontrakAktif(): HasMany
    {
        return $this->kontrak()->where('status_kontrak', 'Aktif');
    }

    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        if ($kata === null || trim($kata) === '') {
            return $query;
        }

        $kata = '%'.trim($kata).'%';

        return $query->where(function (Builder $q) use ($kata) {
            $q->where('id_mitra', 'like', $kata)
                ->orWhere('nama_pemilik', 'like', $kata)
                ->orWhere('nama_perusahaan', 'like', $kata)
                ->orWhereHas('kontrak', fn (Builder $k) => $k->where('no_kontrak', 'like', $kata));
        });
    }

    public function scopeSektor(Builder $query, ?string $sektor): Builder
    {
        return $sektor === null ? $query : $query->where('sektor_usaha', $sektor);
    }
}
