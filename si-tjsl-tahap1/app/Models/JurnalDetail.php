<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JurnalDetail extends Model
{
    protected $table = 'jurnal_detail';

    protected $primaryKey = 'id_detail';

    protected $fillable = [
        'no_bukti',
        'kode_rekening',
        'debet',
        'kredit',
        'deskripsi',
    ];

    protected function casts(): array
    {
        return [
            'debet' => 'decimal:2',
            'kredit' => 'decimal:2',
        ];
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(JurnalUmum::class, 'no_bukti', 'no_bukti');
    }

    public function coa(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'kode_rekening', 'kode_rekening');
    }

    public function scopeAkun(Builder $query, string $kodeRekening): Builder
    {
        return $query->where('kode_rekening', $kodeRekening);
    }

    /**
     * Detail jurnal yang kepalanya bertanggal dalam rentang tertentu (untuk buku besar).
     */
    public function scopeRentang(Builder $query, string $dari, string $sampai): Builder
    {
        return $query->whereHas('jurnal', fn (Builder $j) => $j->whereBetween('tanggal', [$dari, $sampai]));
    }
}
