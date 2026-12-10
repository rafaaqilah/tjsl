<?php

namespace App\Models;

use App\Enums\StatusVerifikasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Keputusan tetap: tidak memakai no_kontrak. Kontrak dibaca dari angsuran setelah Diterima.
 */
class KonfirmasiPembayaran extends Model
{
    protected $table = 'konfirmasi_pembayaran';

    protected $primaryKey = 'id_konfirmasi';

    protected $fillable = [
        'id_mitra',
        'id_user',
        'tanggal',
        'jumlah',
        'pembayaran_bank',
        'bukti_transfer',
        'bukti_mime',
        'bukti_ukuran',
        'token_kirim',
        'status_verifikasi',
        'alasan_penolakan',
        'referensi_mutasi',
        'tanggal_mutasi',
        'diverifikasi_oleh',
        'diverifikasi_pada',
    ];

    protected $hidden = [
        'bukti_transfer',
        'token_kirim',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tanggal_mutasi' => 'date',
            'jumlah' => 'decimal:2',
            'bukti_ukuran' => 'integer',
            'status_verifikasi' => StatusVerifikasi::class,
            'diverifikasi_pada' => 'datetime',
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

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh', 'id_user');
    }

    public function angsuran(): HasOne
    {
        return $this->hasOne(Angsuran::class, 'id_konfirmasi', 'id_konfirmasi');
    }

    public function scopeMenungguVerifikasi(Builder $query): Builder
    {
        return $query->where('status_verifikasi', StatusVerifikasi::MenungguVerifikasi->value);
    }

    public function scopeStatus(Builder $query, StatusVerifikasi $status): Builder
    {
        return $query->where('status_verifikasi', $status->value);
    }

    public function scopeMilikMitra(Builder $query, string $idMitra): Builder
    {
        return $query->where('id_mitra', $idMitra);
    }

    public function masihMenunggu(): bool
    {
        return $this->status_verifikasi === StatusVerifikasi::MenungguVerifikasi;
    }
}
