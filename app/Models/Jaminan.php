<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Jaminan extends Model
{
    protected $table = 'jaminan';

    protected $primaryKey = 'id_jaminan';

    protected $fillable = [
        'no_kontrak',
        'tanggal_masuk',
        'jenis_jaminan',
        'jaminan',
        'keterangan',
        'tempat_simpan',
        'alamat_simpan',
        'tanggal_pengambilan',
        'keterangan_pengambilan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date',
            'tanggal_pengambilan' => 'date',
        ];
    }

    public function kontrak(): BelongsTo
    {
        return $this->belongsTo(KontrakPinjaman::class, 'no_kontrak', 'no_kontrak');
    }

    public function scopeMasihDisimpan(Builder $query): Builder
    {
        return $query->whereNull('tanggal_pengambilan');
    }
}
