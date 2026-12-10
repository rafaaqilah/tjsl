<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaldoAwal extends Model
{
    protected $table = 'saldo_awal';

    protected $primaryKey = 'id_saldo';

    protected $fillable = [
        'kode_rekening',
        'periode',
        'saldo',
    ];

    protected function casts(): array
    {
        return [
            'saldo' => 'decimal:2',
        ];
    }

    public function coa(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'kode_rekening', 'kode_rekening');
    }

    /**
     * @param  string  $periode  format YYYY-MM
     */
    public function scopePeriode(Builder $query, string $periode): Builder
    {
        return $query->where('periode', $periode);
    }
}
