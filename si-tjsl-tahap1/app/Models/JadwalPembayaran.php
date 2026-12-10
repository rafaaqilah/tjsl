<?php

namespace App\Models;

use App\Domain\Uang;
use App\Enums\StatusJadwal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalPembayaran extends Model
{
    protected $table = 'jadwal_pembayaran';

    protected $primaryKey = 'id_jadwal';

    protected $fillable = [
        'no_kontrak',
        'no',
        'tanggal_jatuh_tempo',
        'pokok',
        'jasa',
        'jumlah',
        'pokok_terbayar',
        'jasa_terbayar',
        'status_jadwal',
    ];

    protected function casts(): array
    {
        return [
            'no' => 'integer',
            'tanggal_jatuh_tempo' => 'date',
            'pokok' => 'decimal:2',
            'jasa' => 'decimal:2',
            'jumlah' => 'decimal:2',
            'pokok_terbayar' => 'decimal:2',
            'jasa_terbayar' => 'decimal:2',
            'status_jadwal' => StatusJadwal::class,
        ];
    }

    public function kontrak(): BelongsTo
    {
        return $this->belongsTo(KontrakPinjaman::class, 'no_kontrak', 'no_kontrak');
    }

    public function alokasi(): HasMany
    {
        return $this->hasMany(AlokasiAngsuran::class, 'id_jadwal', 'id_jadwal');
    }

    public function sisaPokokSen(): int
    {
        return Uang::keSen($this->pokok) - Uang::keSen($this->pokok_terbayar);
    }

    public function sisaJasaSen(): int
    {
        return Uang::keSen($this->jasa) - Uang::keSen($this->jasa_terbayar);
    }

    public function sisa(): string
    {
        return Uang::keDesimal($this->sisaPokokSen() + $this->sisaJasaSen());
    }

    public function scopeBelumLunas(Builder $query): Builder
    {
        return $query->where('status_jadwal', '!=', StatusJadwal::Lunas->value);
    }

    /**
     * Jadwal yang sudah jatuh tempo per tanggal tertentu (default hari ini).
     */
    public function scopeJatuhTempo(Builder $query, ?string $perTanggal = null): Builder
    {
        return $query->whereDate('tanggal_jatuh_tempo', '<=', $perTanggal ?? now()->toDateString());
    }

    /**
     * Jadwal yang jatuh tempo dalam rentang hari ke depan (untuk beranda mitra).
     */
    public function scopeAkanJatuhTempo(Builder $query, int $hari = 7): Builder
    {
        return $query->whereBetween('tanggal_jatuh_tempo', [now()->toDateString(), now()->addDays($hari)->toDateString()]);
    }

    public function scopeTertunggak(Builder $query, ?string $perTanggal = null): Builder
    {
        return $query->belumLunas()->jatuhTempo($perTanggal);
    }
}
