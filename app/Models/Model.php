<?php

/**
 * Semua model SI TJSL dalam satu file.
 * File ini dimuat lewat composer.json bagian "autoload" > "files".
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public const MITRA = 'Mitra Binaan';
    public const OPERASIONAL = 'Staf Operasional';
    public const AKUNTANSI = 'Staf Akuntansi';
    public const MANAGER = 'Manager';
    public const ADMIN = 'Admin';

    public const SEMUA_PERAN = [self::MITRA, self::OPERASIONAL, self::AKUNTANSI, self::MANAGER, self::ADMIN];

    protected $fillable = ['nama', 'username', 'password', 'peran', 'no_kontrak', 'aktif', 'harus_ganti_password', 'sandi_sementara'];

    protected $hidden = ['password', 'remember_token', 'sandi_sementara'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'aktif' => 'boolean',
            'harus_ganti_password' => 'boolean',
            'sandi_sementara' => 'encrypted',
        ];
    }

    public function kontrak(): BelongsTo
    {
        return $this->belongsTo(Kontrak::class, 'no_kontrak', 'no_kontrak');
    }

    public function punyaPeran(string ...$peran): bool
    {
        return in_array($this->peran, $peran, true);
    }

    public function adalahMitra(): bool
    {
        return $this->peran === self::MITRA;
    }
}

class Akun extends Model
{
    public const GOLONGAN = [
        'Aset Lancar', 'Aset Tetap', 'Aset Lain-lain',
        'Liabilitas Jangka Pendek', 'Liabilitas Jangka Panjang',
        'Aset Neto', 'Pendapatan', 'Beban',
    ];

    protected $table = 'akun';
    protected $primaryKey = 'kode';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = ['kode', 'nama', 'golongan', 'posisi', 'kas', 'aktif'];

    protected function casts(): array
    {
        return ['kas' => 'boolean', 'aktif' => 'boolean'];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }
}

class Proposal extends Model
{
    protected $table = 'proposal';

    protected $fillable = [
        'nomor', 'tanggal', 'nama', 'nama_usaha', 'no_ktp', 'no_telp', 'alamat', 'alamat_usaha', 'provinsi', 'kabupaten',
        'sektor', 'jenis', 'nilai_pengajuan', 'status', 'tanggal_keputusan', 'nilai_disetujui', 'catatan_kelayakan', 'dinilai_oleh',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'tanggal_keputusan' => 'date', 'nilai_pengajuan' => 'decimal:2', 'nilai_disetujui' => 'decimal:2'];
    }

    public function penilai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dinilai_oleh');
    }

    public function survei(): HasMany
    {
        return $this->hasMany(Survei::class, 'id_proposal');
    }

    public function kontrak(): HasOne
    {
        return $this->hasOne(Kontrak::class, 'id_proposal');
    }
}

class Survei extends Model
{
    protected $table = 'survei';

    protected $fillable = ['id_proposal', 'tanggal', 'petugas', 'petugas_2', 'mulai_usaha', 'omzet_bulanan', 'rekomendasi', 'nilai_rekomendasi', 'catatan'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'mulai_usaha' => 'date', 'omzet_bulanan' => 'decimal:2', 'nilai_rekomendasi' => 'decimal:2'];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class, 'id_proposal');
    }

    /** Nama petugas survei (1 atau 2 orang) untuk ditampilkan. */
    public function getNamaPetugasAttribute(): string
    {
        return collect([$this->petugas, $this->petugas_2])->filter()->join(' & ');
    }
}

class Kontrak extends Model
{
    protected $table = 'kontrak';
    protected $primaryKey = 'no_kontrak';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'no_kontrak', 'nama_mitra', 'nama_usaha', 'no_ktp', 'no_telp', 'alamat', 'alamat_usaha', 'provinsi', 'kabupaten', 'sektor', 'mulai_usaha',
        'id_proposal', 'tanggal_kontrak', 'tanggal_realisasi', 'mulai_cicil', 'lama_bulan', 'pinjaman', 'persen_jasa', 'jasa',
        'angsuran_bulanan', 'jasa_dibayar_awal', 'no_briva', 'status', 'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kontrak' => 'date',
            'tanggal_realisasi' => 'date',
            'mulai_usaha' => 'date',
            'mulai_cicil' => 'date',
            'lama_bulan' => 'integer',
            'pinjaman' => 'decimal:2',
            'persen_jasa' => 'decimal:2',
            'jasa' => 'decimal:2',
            'angsuran_bulanan' => 'decimal:2',
            'jasa_dibayar_awal' => 'decimal:2',
        ];
    }

    public function jurnal(): HasMany
    {
        return $this->hasMany(Jurnal::class, 'no_kontrak', 'no_kontrak');
    }

    public function jaminan(): HasMany
    {
        return $this->hasMany(Jaminan::class, 'no_kontrak', 'no_kontrak');
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class, 'id_proposal');
    }

    public function penyaluran(): HasOne
    {
        return $this->hasOne(Penyaluran::class, 'no_kontrak', 'no_kontrak');
    }

    public function penagihan(): HasMany
    {
        return $this->hasMany(Penagihan::class, 'no_kontrak', 'no_kontrak');
    }

    public function pengguna(): HasOne
    {
        return $this->hasOne(User::class, 'no_kontrak', 'no_kontrak');
    }

    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        if ($kata === null || trim($kata) === '') {
            return $query;
        }
        $kata = '%'.trim($kata).'%';

        return $query->where(fn ($q) => $q->where('no_kontrak', 'like', $kata)
            ->orWhere('nama_mitra', 'like', $kata)
            ->orWhere('nama_usaha', 'like', $kata));
    }
}

class Jaminan extends Model
{
    protected $table = 'jaminan';

    protected $fillable = ['no_kontrak', 'jenis', 'nomor_dokumen', 'atas_nama', 'nilai_taksiran', 'tanggal_terima', 'tanggal_kembali', 'tempat_simpan', 'alamat_jaminan', 'keterangan'];

    protected function casts(): array
    {
        return ['tanggal_terima' => 'date', 'tanggal_kembali' => 'date', 'nilai_taksiran' => 'decimal:2'];
    }

    public function kontrak(): BelongsTo
    {
        return $this->belongsTo(Kontrak::class, 'no_kontrak', 'no_kontrak');
    }
}

class Jurnal extends Model
{
    public const JENIS = ['Angsuran', 'Penyaluran', 'Piutang', 'Penyisihan', 'Pendapatan', 'Beban', 'Saldo Awal', 'Umum'];

    protected $table = 'jurnal';

    protected $fillable = ['no_bukti', 'tanggal', 'jenis', 'no_kontrak', 'no_angsuran', 'bayar', 'id_koreksi', 'keterangan', 'otomatis', 'referensi', 'no_referensi', 'dibuat_oleh'];

    /** Jenis bayar pada jurnal cicilan. Kosong pada data lama = Angsuran. */
    public const BAYAR = ['Angsuran', 'Koreksi', 'Pembalik'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'otomatis' => 'boolean'];
    }

    /** Simpan tanggal tanpa jam supaya perbandingan tanggal sama di MySQL dan SQLite. */
    public function setTanggalAttribute(mixed $nilai): void
    {
        $this->attributes['tanggal'] = \Illuminate\Support\Carbon::parse($nilai)->toDateString();
    }

    public function detail(): HasMany
    {
        return $this->hasMany(JurnalDetail::class, 'id_jurnal');
    }

    public function kontrak(): BelongsTo
    {
        return $this->belongsTo(Kontrak::class, 'no_kontrak', 'no_kontrak');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /** Jurnal pembalik yang membatalkan cicilan ini (ada bila cicilan ini sudah dikoreksi). */
    public function pembalik(): HasOne
    {
        return $this->hasOne(Jurnal::class, 'id_koreksi')->where('bayar', 'Pembalik');
    }

    /** Cicilan lama yang dikoreksi oleh jurnal ini (untuk jurnal Koreksi dan Pembalik). */
    public function dikoreksi(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'id_koreksi');
    }

    /** Jenis bayar yang dipakai tampilan: data lama (kosong) dianggap Angsuran. */
    public function jenisBayar(): string
    {
        return $this->bayar ?: 'Angsuran';
    }
}

/** Jejak audit perubahan data penting (koreksi cicilan): siapa, kapan, alasan, sebelum dan sesudah. */
class JejakAudit extends Model
{
    protected $table = 'jejak_audit';

    public const UPDATED_AT = null;

    protected $fillable = ['id_pengguna', 'aksi', 'no_kontrak', 'tabel', 'id_data', 'alasan', 'data_sebelum', 'data_sesudah', 'alamat_ip'];

    protected function casts(): array
    {
        return ['data_sebelum' => 'array', 'data_sesudah' => 'array'];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }
}

class JurnalDetail extends Model
{
    protected $table = 'jurnal_detail';
    public $timestamps = false;

    protected $fillable = ['id_jurnal', 'kode_akun', 'debet', 'kredit'];

    protected function casts(): array
    {
        return ['debet' => 'decimal:2', 'kredit' => 'decimal:2'];
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'id_jurnal');
    }

    public function akun(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'kode_akun', 'kode');
    }
}

class Konfirmasi extends Model
{
    protected $table = 'konfirmasi';

    protected $fillable = [
        'id_user', 'angsuran_ke', 'tanggal_bayar', 'jumlah', 'nama_pengirim', 'bank_pengirim', 'catatan', 'file_bukti', 'status', 'alasan_tolak',
        'id_jurnal', 'token', 'diverifikasi_oleh',
    ];

    protected function casts(): array
    {
        return ['tanggal_bayar' => 'date', 'jumlah' => 'decimal:2'];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'id_jurnal');
    }

    /** Staf yang menerima atau menolak konfirmasi. */
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }
}

class KritikSaran extends Model
{
    protected $table = 'kritik_saran';

    protected $fillable = ['id_user', 'isi', 'status', 'tanggapan', 'ditanggapi_oleh'];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}

class Penagihan extends Model
{
    public const CARA = ['WhatsApp', 'Telepon', 'Kunjungan', 'Surat'];

    protected $table = 'penagihan';

    protected $fillable = [
        'no_kontrak', 'tanggal', 'cara', 'nomor_surat', 'surat_ke', 'tunggakan', 'telat', 'kolektibilitas',
        'hasil', 'janji_bayar', 'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'janji_bayar' => 'date', 'tunggakan' => 'decimal:2', 'telat' => 'integer', 'surat_ke' => 'integer'];
    }

    public function setTanggalAttribute(mixed $nilai): void
    {
        $this->attributes['tanggal'] = \Illuminate\Support\Carbon::parse($nilai)->toDateString();
    }

    public function kontrak(): BelongsTo
    {
        return $this->belongsTo(Kontrak::class, 'no_kontrak', 'no_kontrak');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function bukti(): HasMany
    {
        return $this->hasMany(BuktiPenagihan::class, 'id_penagihan')->orderBy('id');
    }
}

/** Lampiran bukti penagihan (file di disk privat "penagihan"). */
class BuktiPenagihan extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'bukti_penagihan';

    protected $fillable = ['id_penagihan', 'nama_file', 'path', 'mime', 'ukuran', 'diunggah_oleh'];

    protected function casts(): array
    {
        return ['ukuran' => 'integer'];
    }

    public function penagihan(): BelongsTo
    {
        return $this->belongsTo(Penagihan::class, 'id_penagihan');
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }

    public function gambar(): bool
    {
        return str_starts_with($this->mime, 'image/');
    }
}

class Penyaluran extends Model
{
    protected $table = 'penyaluran';

    protected $fillable = [
        'no_kontrak', 'tanggal', 'jumlah', 'rekening_sumber', 'bank_tujuan', 'no_rekening_tujuan', 'atas_nama',
        'no_referensi', 'file_bukti', 'keterangan', 'id_jurnal', 'dicatat_oleh',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'jumlah' => 'decimal:2'];
    }

    public function setTanggalAttribute(mixed $nilai): void
    {
        $this->attributes['tanggal'] = \Illuminate\Support\Carbon::parse($nilai)->toDateString();
    }

    public function kontrak(): BelongsTo
    {
        return $this->belongsTo(Kontrak::class, 'no_kontrak', 'no_kontrak');
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'id_jurnal');
    }

    public function rekening(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'rekening_sumber', 'kode');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}

class Penyisihan extends Model
{
    protected $table = 'penyisihan';

    protected $fillable = ['tanggal', 'sektor', 'nilai', 'id_jurnal', 'dibuat_oleh'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'nilai' => 'decimal:2'];
    }

    public function setTanggalAttribute(mixed $nilai): void
    {
        $this->attributes['tanggal'] = \Illuminate\Support\Carbon::parse($nilai)->toDateString();
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'id_jurnal');
    }
}
