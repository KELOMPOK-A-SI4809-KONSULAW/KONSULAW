<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Laporan extends Model
{
    use HasFactory;

    public const STATUS_BARU     = 'baru';
    public const STATUS_DIPROSES = 'diproses';
    public const STATUS_SELESAI  = 'selesai';

    public const STATUSES = [
        self::STATUS_BARU,
        self::STATUS_DIPROSES,
        self::STATUS_SELESAI,
    ];

    public const TARGET_ADVOKAT = 'advokat';
    public const TARGET_LAYANAN = 'layanan';
    public const TARGET_ULASAN  = 'ulasan';

    public const TARGET_TIPES = [
        self::TARGET_ADVOKAT,
        self::TARGET_LAYANAN,
        self::TARGET_ULASAN,
    ];

    protected $table = 'laporan';

    protected $fillable = [
        'pelapor_id',
        'ditangani_oleh',
        'target_tipe',
        'target_id',
        'alasan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'target_id' => 'integer',
        ];
    }

    /**
     * Filter laporan berdasarkan status valid.
     */
    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        if ($status !== null && in_array($status, self::STATUSES, true)) {
            return $query->where('status', $status);
        }

        return $query;
    }

    public function scopeBaru(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_BARU);
    }

    public function scopeDiproses(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DIPROSES);
    }

    public function scopeSelesai(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SELESAI);
    }

    /**
     * Laporan yang masih aktif ditinjau (belum selesai).
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_BARU, self::STATUS_DIPROSES]);
    }

    /**
     * Filter laporan berdasarkan tipe target yang dilaporkan.
     */
    public function scopeTargetTipe(Builder $query, ?string $targetTipe): Builder
    {
        if ($targetTipe !== null && in_array($targetTipe, self::TARGET_TIPES, true)) {
            return $query->where('target_tipe', $targetTipe);
        }

        return $query;
    }

    /**
     * Label status berbahasa Indonesia selaras dengan UI badge-status.
     */
    public function labelStatus(): string
    {
        return match ($this->status) {
            self::STATUS_BARU     => 'Baru',
            self::STATUS_DIPROSES => 'Diproses',
            self::STATUS_SELESAI  => 'Selesai',
            default               => ucfirst((string) $this->status),
        };
    }

    /**
     * Label tipe target laporan untuk tampilan admin & pengguna.
     */
    public function labelTargetTipe(): string
    {
        return match ($this->target_tipe) {
            self::TARGET_ADVOKAT => 'Profil Advokat',
            self::TARGET_LAYANAN => 'Layanan Konsultasi',
            self::TARGET_ULASAN  => 'Ulasan Klien',
            default              => ucfirst((string) $this->target_tipe),
        };
    }

    public function isSelesai(): bool
    {
        return $this->status === self::STATUS_SELESAI;
    }

    /**
     * Mengambil model target laporan sesuai tipe targetnya.
     * Catatan kontrak data: untuk TARGET_ADVOKAT, target_id merujuk ke profil_advokat.id.
     */
    public function resolveTarget(): ?Model
    {
        if (! $this->target_id) {
            return null;
        }

        return match ($this->target_tipe) {
            self::TARGET_ADVOKAT => ProfilAdvokat::with('user')->find($this->target_id),
            self::TARGET_LAYANAN => Konsultasi::with(['masyarakat', 'advokat'])->find($this->target_id),
            self::TARGET_ULASAN  => Ulasan::with(['masyarakat', 'advokat', 'konsultasi'])->find($this->target_id),
            default              => null,
        };
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelapor_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditangani_oleh');
    }

    public function targetAdvokat(): BelongsTo
    {
        return $this->belongsTo(ProfilAdvokat::class, 'target_id');
    }

    public function targetKonsultasi(): BelongsTo
    {
        return $this->belongsTo(Konsultasi::class, 'target_id');
    }

    public function targetUlasan(): BelongsTo
    {
        return $this->belongsTo(Ulasan::class, 'target_id');
    }
}

