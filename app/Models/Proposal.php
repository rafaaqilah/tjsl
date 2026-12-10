<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Proposal extends Model
{
    protected $table = 'proposal';

    protected $primaryKey = 'id_proposal';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id_proposal',
        'id_mitra',
        'tanggal_masuk',
        'status_proposal',
        'jumlah_pengajuan',
        'hasil_kelayakan',
        'catatan_kelayakan',
        'dinilai_oleh',
        'dinilai_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date',
            'jumlah_pengajuan' => 'decimal:2',
            'dinilai_pada' => 'datetime',
        ];
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(MitraBinaan::class, 'id_mitra', 'id_mitra');
    }

    public function survei(): HasOne
    {
        return $this->hasOne(Survei::class, 'id_proposal', 'id_proposal');
    }

    public function kontrak(): HasOne
    {
        return $this->hasOne(KontrakPinjaman::class, 'id_proposal', 'id_proposal');
    }

    public function penilai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dinilai_oleh', 'id_user');
    }

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status_proposal', $status);
    }

    public function scopeMenungguPenilaian(Builder $query): Builder
    {
        return $query->where('status_proposal', 'Disurvei')->whereNull('hasil_kelayakan');
    }
}
