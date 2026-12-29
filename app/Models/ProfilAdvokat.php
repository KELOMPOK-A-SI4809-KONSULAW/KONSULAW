<?php

namespace App\Models;

use App\Observers\ProfilAdvokatObserver;
use App\Services\ProfilAdvokatService;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy(ProfilAdvokatObserver::class)]
class ProfilAdvokat extends Model
{
    use HasFactory;

    public const STATUS_BELUM_DIAJUKAN = 'belum_diajukan';
    public const STATUS_PENDING        = 'pending';
    public const STATUS_TERVERIFIKASI  = 'terverifikasi';
    public const STATUS_DITOLAK        = 'ditolak';

    public const STATUSES = [
        self::STATUS_BELUM_DIAJUKAN,
        self::STATUS_PENDING,
        self::STATUS_TERVERIFIKASI,
        self::STATUS_DITOLAK,
    ];

    protected $table = 'profil_advokat';

    protected $fillable = [
        'user_id',
        'no_kta',
        'no_bas',
        'no_lisensi',
        'pengalaman',
        'tahun_mulai_praktik',
        'biografi',
        'nama_organisasi',
        'tarif_konsultasi',
        'kuota_probono',
        'kuota_terpakai',
        'tersedia',
        'ketersediaan',
        'status_verifikasi',
        'catatan_verifikasi',
        'diajukan_pada',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'rating_rata',
    ];

    /**
     * Hitung persentase kelengkapan profil (0-100).
     * Bobot: 4 komponen @ 25%
     */
    public function persentaseKelengkapan(): int
    {
        return app(ProfilAdvokatService::class)->hitungPersentaseKelengkapan($this);
    }

    /**
     * Apakah profil sudah bisa dikirim untuk verifikasi?
     */
    public function siapDikirim(): bool
    {
        return $this->persentaseKelengkapan() === 100;
    }

    protected function casts(): array
    {
        return [
            'tahun_mulai_praktik' => 'integer',
            'tarif_konsultasi'    => 'decimal:2',
            'kuota_probono'       => 'integer',
            'kuota_terpakai'      => 'integer',
            'tersedia'            => 'boolean',
            'ketersediaan'        => 'boolean',
            'rating_rata'         => 'decimal:2',
            'diajukan_pada'       => 'datetime',
            'diverifikasi_pada'   => 'datetime',
        ];
    }

    public function scopeTerverifikasi(Builder $query): Builder
    {
        return $query
            ->where('status_verifikasi', self::STATUS_TERVERIFIKASI)
            ->whereHas('user', fn ($userQuery) => $userQuery->where('status_akun', 'aktif'));
    }

    public function scopeTersedia(Builder $query): Builder
    {
        return $query->where('tersedia', true);
    }

    public function isTerverifikasi(): bool
    {
        return $this->status_verifikasi === self::STATUS_TERVERIFIKASI;
    }

    public function sisaKuotaProBono(): int
    {
        return max(0, (int) $this->kuota_probono - (int) $this->kuota_terpakai);
    }

    /**
     * Relasi ke User
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke Admin yang memverifikasi
     */
    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    /**
     * Relasi ke Dokumen Advokat
     */
    public function dokumen(): HasMany
    {
        return $this->hasMany(DokumenAdvokat::class, 'profil_advokat_id');
    }

    /**
     * Relasi Many-to-Many ke Wilayah Praktik
     */
    public function wilayahPraktik(): BelongsToMany
    {
        return $this->belongsToMany(Wilayah::class, 'advokat_wilayah', 'profil_advokat_id', 'wilayah_id')
                    ->withTimestamps();
    }

    /**
     * Relasi Many-to-Many ke Bidang Hukum
     */
    public function bidangHukum(): BelongsToMany
    {
        return $this->belongsToMany(BidangHukum::class, 'advokat_bidang', 'profil_advokat_id', 'bidang_id')
                    ->withTimestamps();
    }

    /**
     * Relasi ke Ulasan Klien
     */
    public function ulasan(): HasMany
    {
        return $this->hasMany(Ulasan::class, 'advokat_id', 'user_id');
    }

    /**
     * Relasi ke Ulasan Klien yang telah lolos moderasi ('disetujui')
     */
    public function ulasanDisetujui(): HasMany
    {
        return $this->hasMany(Ulasan::class, 'advokat_id', 'user_id')
                    ->where('status_moderasi', 'disetujui');
    }
}

