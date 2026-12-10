<?php

namespace App\Models;

use App\Enums\StatusKritikSaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KritikSaran extends Model
{
    protected $table = 'kritik_saran';

    protected $primaryKey = 'id_kritik_saran';

    protected $fillable = [
        'id_mitra',
        'id_user',
        'jenis',
        'judul',
        'isi',
        'status',
        'tanggapan',
        'ditanggapi_oleh',
        'ditanggapi_pada',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusKritikSaran::class,
            'ditanggapi_pada' => 'datetime',
        ];
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(MitraBinaan::class, 'id_mitra', 'id_mitra');
    }

    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function penanggap(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditanggapi_oleh', 'id_user');
    }

    public function scopeBaru(Builder $query): Builder
    {
        return $query->where('status', StatusKritikSaran::Baru->value);
    }

    public function scopeMilikMitra(Builder $query, string $idMitra): Builder
    {
        return $query->where('id_mitra', $idMitra);
    }
}
