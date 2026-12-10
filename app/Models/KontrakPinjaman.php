<?php

namespace App\Models;

use App\Domain\Uang;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KontrakPinjaman extends Model
{
    protected $table = 'kontrak_pinjaman';

    protected $primaryKey = 'no_kontrak';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'no_kontrak',
        'id_mitra',
        'id_proposal',
        'tanggal_realisasi',
        'tanggal_mulai_cicil',
        'tanggal_jatuh_tempo',
        'pinjaman',
        'jasa_pinjaman',
        'persen_jasa',
        'lama_angsuran',
        'cicilan_per_bulan',
        'tahun_salur',
        'no_virtual_account',
        'kel_kondite',
        'tanggal_mutasi_bermasalah',
        'status_kontrak',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_realisasi' => 'date',
            'tanggal_mulai_cicil' => 'date',
            'tanggal_jatuh_tempo' => 'date',
            'tanggal_mutasi_bermasalah' => 'date',
            'pinjaman' => 'decimal:2',
            'jasa_pinjaman' => 'decimal:2',
            'persen_jasa' => 'decimal:2',
            'cicilan_per_bulan' => 'decimal:2',
            'lama_angsuran' => 'integer',
            'tahun_salur' => 'integer',
        ];
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(MitraBinaan::class, 'id_mitra', 'id_mitra');
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class, 'id_proposal', 'id_proposal');
    }

    public function jaminan(): HasMany
    {
        return $this->hasMany(Jaminan::class, 'no_kontrak', 'no_kontrak');
    }

    public function penyaluran(): HasMany
    {
        return $this->hasMany(Penyaluran::class, 'no_kontrak', 'no_kontrak');
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(JadwalPembayaran::class, 'no_kontrak', 'no_kontrak');
    }

    public function angsuran(): HasMany
    {
        return $this->hasMany(Angsuran::class, 'no_kontrak', 'no_kontrak');
    }

    public function kolektibilitas(): HasMany
    {
        return $this->hasMany(Kolektibilitas::class, 'no_kontrak', 'no_kontrak');
    }

    public function suratTagih(): HasMany
    {
        return $this->hasMany(SuratTagih::class, 'no_kontrak', 'no_kontrak');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_kontrak', 'Aktif');
    }

    public function scopeTahunSalur(Builder $query, int $tahun): Builder
    {
        return $query->where('tahun_salur', $tahun);
    }

    public function sudahDisalurkan(): bool
    {
        return $this->penyaluran()->exists();
    }

    /**
     * Saldo pokok = pinjaman - pokok yang sudah terbayar pada seluruh jadwal.
     */
    public function saldoPokok(): string
    {
        $terbayar = Uang::dariAgregat($this->jadwal()->sum('pokok_terbayar'));

        return Uang::keDesimal(Uang::keSen($this->pinjaman) - $terbayar);
    }

    /**
     * Saldo jasa = total jasa jadwal - jasa yang sudah terbayar.
     */
    public function saldoJasa(): string
    {
        $jasa = Uang::dariAgregat($this->jadwal()->sum('jasa'));
        $terbayar = Uang::dariAgregat($this->jadwal()->sum('jasa_terbayar'));

        return Uang::keDesimal($jasa - $terbayar);
    }
}
