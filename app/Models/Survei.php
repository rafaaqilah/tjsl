<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Survei extends Model
{
    protected $table = 'survei';

    protected $primaryKey = 'id_survei';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id_survei',
        'id_proposal',
        'tanggal_survei',
        'nama_petugas_survei',
        'nama_petugas_survei_2',
        'keterangan',
        'usulan_pinjaman',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_survei' => 'date',
            'usulan_pinjaman' => 'decimal:2',
        ];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class, 'id_proposal', 'id_proposal');
    }
}
