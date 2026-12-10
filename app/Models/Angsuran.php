<?php

namespace App\Models;

use App\Enums\SumberAngsuran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Angsuran extends Model
{
    protected $table = 'angsuran';

    protected $primaryKey = 'id_angsuran';

    protected $fillable = [
        'no_kontrak',
        'id_konfirmasi',
        'no_bukti',
        'sumber',
        'tanggal',
        'pokok',
        'jasa',
        'lebih_bayar',
        'jumlah',
        'pembayaran_bank',
        'referensi_mutasi',
        'tanggal_mutasi',
        'status_identifikasi',
        'keterangan',
        'dicatat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tanggal_mutasi' => 'date',
            'pokok' => 'decimal:2',
            'jasa' => 'decimal:2',
            'lebih_bayar' => 'decimal:2',
            'jumlah' => 'decimal:2',
            'sumber' => SumberAngsuran::class,
        ];
    }

    public function kontrak(): BelongsTo
    {
        return $this->belongsTo(KontrakPinjaman::class, 'no_kontrak', 'no_kontrak');
    }

    public function konfirmasi(): BelongsTo
    {
        return $this->belongsTo(KonfirmasiPembayaran::class, 'id_konfirmasi', 'id_konfirmasi');
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(JurnalUmum::class, 'no_bukti', 'no_bukti');
    }

    public function alokasi(): HasMany
    {
        return $this->hasMany(AlokasiAngsuran::class, 'id_angsuran', 'id_angsuran');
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

        return $query->whereYear('tanggal', $tahun)->whereMonth('tanggal', $bulan);
    }

    public function scopeTahun(Builder $query, int $tahun): Builder
    {
        return $query->whereYear('tanggal', $tahun);
    }

    public function scopeBelumTeridentifikasi(Builder $query): Builder
    {
        return $query->where('status_identifikasi', 'Belum Teridentifikasi');
    }
}
