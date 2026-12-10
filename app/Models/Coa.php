<?php

namespace App\Models;

use App\Enums\KelompokAkun;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coa extends Model
{
    protected $table = 'coa';

    protected $primaryKey = 'kode_rekening';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'kode_rekening',
        'nama_rekening',
        'kelompok_akun',
        'saldo_normal',
        'is_kas_setara_kas',
        'aktivitas_arus_kas',
        'aktif',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'kelompok_akun' => KelompokAkun::class,
            'is_kas_setara_kas' => 'boolean',
            'aktif' => 'boolean',
        ];
    }

    public function detailJurnal(): HasMany
    {
        return $this->hasMany(JurnalDetail::class, 'kode_rekening', 'kode_rekening');
    }

    public function saldoAwal(): HasMany
    {
        return $this->hasMany(SaldoAwal::class, 'kode_rekening', 'kode_rekening');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function scopeKelompok(Builder $query, KelompokAkun $kelompok): Builder
    {
        return $query->where('kelompok_akun', $kelompok->value);
    }

    public function scopeKasSetaraKas(Builder $query): Builder
    {
        return $query->where('is_kas_setara_kas', true);
    }
}
