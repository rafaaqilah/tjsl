<?php

namespace App\Models;

use App\Enums\SumberJurnal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JurnalUmum extends Model
{
    protected $table = 'jurnal_umum';

    protected $primaryKey = 'no_bukti';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'no_bukti',
        'tanggal',
        'nilai',
        'grup',
        'uraian',
        'sumber_tipe',
        'sumber_id',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'nilai' => 'decimal:2',
            'sumber_tipe' => SumberJurnal::class,
        ];
    }

    public function detail(): HasMany
    {
        return $this->hasMany(JurnalDetail::class, 'no_bukti', 'no_bukti');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh', 'id_user');
    }

    /**
     * @param  string  $periode  format YYYY-MM
     */
    public function scopePeriode(Builder $query, string $periode): Builder
    {
        [$tahun, $bulan] = array_map('intval', explode('-', $periode));

        return $query->whereYear('tanggal', $tahun)->whereMonth('tanggal', $bulan);
    }

    public function scopeRentang(Builder $query, string $dari, string $sampai): Builder
    {
        return $query->whereBetween('tanggal', [$dari, $sampai]);
    }

    public function scopeOtomatis(Builder $query): Builder
    {
        return $query->where('sumber_tipe', '!=', SumberJurnal::Manual->value);
    }

    public function otomatis(): bool
    {
        return $this->sumber_tipe->otomatis();
    }
}
