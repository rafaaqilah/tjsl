<?php

namespace App\Models;

use App\Enums\KategoriAlokasi;
use App\Enums\KomponenAlokasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlokasiAngsuran extends Model
{
    protected $table = 'alokasi_angsuran';

    protected $primaryKey = 'id_alokasi';

    protected $fillable = [
        'id_angsuran',
        'id_jadwal',
        'komponen',
        'kategori',
        'nominal',
    ];

    protected function casts(): array
    {
        return [
            'komponen' => KomponenAlokasi::class,
            'kategori' => KategoriAlokasi::class,
            'nominal' => 'decimal:2',
        ];
    }

    public function angsuran(): BelongsTo
    {
        return $this->belongsTo(Angsuran::class, 'id_angsuran', 'id_angsuran');
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPembayaran::class, 'id_jadwal', 'id_jadwal');
    }

    public function scopeKomponen(Builder $query, KomponenAlokasi $komponen): Builder
    {
        return $query->where('komponen', $komponen->value);
    }
}
