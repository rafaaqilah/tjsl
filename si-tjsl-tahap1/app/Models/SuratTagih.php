<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratTagih extends Model
{
    protected $table = 'surat_tagih';

    protected $primaryKey = 'no_surat';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'no_surat',
        'no_kontrak',
        'id_kolektibilitas',
        'tanggal_surat',
        'kewajiban',
        'jumlah_cicilan',
        'tunggakan',
        'tahun',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_surat' => 'date',
            'kewajiban' => 'decimal:2',
            'jumlah_cicilan' => 'decimal:2',
            'tunggakan' => 'decimal:2',
            'tahun' => 'integer',
        ];
    }

    public function kontrak(): BelongsTo
    {
        return $this->belongsTo(KontrakPinjaman::class, 'no_kontrak', 'no_kontrak');
    }

    public function kolektibilitas(): BelongsTo
    {
        return $this->belongsTo(Kolektibilitas::class, 'id_kolektibilitas', 'id_kolektibilitas');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh', 'id_user');
    }

    public function scopeTahun(Builder $query, int $tahun): Builder
    {
        return $query->where('tahun', $tahun);
    }
}
