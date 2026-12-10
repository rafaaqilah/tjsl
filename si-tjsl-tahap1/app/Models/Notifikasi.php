<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    public const TIPE_KONFIRMASI_BARU = 'konfirmasi_baru';

    public const TIPE_KRITIK_SARAN_BARU = 'kritik_saran_baru';

    protected $table = 'notifikasi';

    protected $primaryKey = 'id_notifikasi';

    protected $fillable = [
        'id_user',
        'tipe',
        'judul',
        'pesan',
        'referensi_id',
        'url',
        'dibaca_pada',
    ];

    protected function casts(): array
    {
        return [
            'dibaca_pada' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function scopeBelumDibaca(Builder $query): Builder
    {
        return $query->whereNull('dibaca_pada');
    }

    public function scopeUntuk(Builder $query, int $idUser): Builder
    {
        return $query->where('id_user', $idUser);
    }

    /**
     * Notifikasi yang dibuat setelah id tertentu; dipakai polling untuk menampilkan pop-up
     * hanya bagi notifikasi yang belum pernah ditampilkan di halaman.
     */
    public function scopeSetelah(Builder $query, int $idNotifikasi): Builder
    {
        return $query->where('id_notifikasi', '>', $idNotifikasi);
    }

    public function tandaiDibaca(): void
    {
        if ($this->dibaca_pada === null) {
            $this->forceFill(['dibaca_pada' => now()])->save();
        }
    }
}
