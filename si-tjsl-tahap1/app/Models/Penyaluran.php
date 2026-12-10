<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penyaluran extends Model
{
    protected $table = 'penyaluran';

    protected $primaryKey = 'id_penyaluran';

    protected $fillable = [
        'no_kontrak',
        'no_bukti',
        'no_bg',
        'atas_nama',
        'no_rekening',
        'bank_tujuan',
        'tanggal_transfer',
        'jumlah',
        'dicatat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_transfer' => 'date',
            'jumlah' => 'decimal:2',
        ];
    }

    public function kontrak(): BelongsTo
    {
        return $this->belongsTo(KontrakPinjaman::class, 'no_kontrak', 'no_kontrak');
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(JurnalUmum::class, 'no_bukti', 'no_bukti');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh', 'id_user');
    }

    /**
     * @param  string  $periode  format YYYY-MM
     */
    public function scopePeriode(Builder $query, string $periode): Builder
    {
        [$tahun, $bulan] = array_map('intval', explode('-', $periode));

        return $query->whereYear('tanggal_transfer', $tahun)->whereMonth('tanggal_transfer', $bulan);
    }

    public function scopeTahun(Builder $query, int $tahun): Builder
    {
        return $query->whereYear('tanggal_transfer', $tahun);
    }
}
