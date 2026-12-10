<?php

namespace App\Models;

use App\Enums\StatusKolektibilitas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kolektibilitas extends Model
{
    protected $table = 'kolektibilitas';

    protected $primaryKey = 'id_kolektibilitas';

    protected $fillable = [
        'no_kontrak',
        'bulan',
        'tahun',
        'kewajiban',
        'cicilan',
        'tunggakan',
        'jumlah_jadwal_tertunggak',
        'telat',
        'saldo_pinjaman',
        'saldo_jasa',
        'jumlah_saldo',
        'status_sistem',
        'status_kolek',
        'tindakan_penagihan',
        'alasan_penetapan',
        'ditetapkan_oleh',
    ];

    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'tahun' => 'integer',
            'kewajiban' => 'decimal:2',
            'cicilan' => 'decimal:2',
            'tunggakan' => 'decimal:2',
            'jumlah_jadwal_tertunggak' => 'integer',
            'telat' => 'integer',
            'saldo_pinjaman' => 'decimal:2',
            'saldo_jasa' => 'decimal:2',
            'jumlah_saldo' => 'decimal:2',
            'status_sistem' => StatusKolektibilitas::class,
            'status_kolek' => StatusKolektibilitas::class,
        ];
    }

    public function kontrak(): BelongsTo
    {
        return $this->belongsTo(KontrakPinjaman::class, 'no_kontrak', 'no_kontrak');
    }

    public function penetap(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditetapkan_oleh', 'id_user');
    }

    public function suratTagih(): HasMany
    {
        return $this->hasMany(SuratTagih::class, 'id_kolektibilitas', 'id_kolektibilitas');
    }

    public function scopePeriode(Builder $query, int $tahun, int $bulan): Builder
    {
        return $query->where('tahun', $tahun)->where('bulan', $bulan);
    }

    public function scopeStatus(Builder $query, StatusKolektibilitas $status): Builder
    {
        return $query->where('status_kolek', $status->value);
    }

    public function ditetapkanManual(): bool
    {
        return $this->ditetapkan_oleh !== null;
    }
}
