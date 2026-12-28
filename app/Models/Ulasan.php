<?php

namespace App\Models;

use App\Observers\UlasanObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy(UlasanObserver::class)]
class Ulasan extends Model
{
    use HasFactory;

    public const STATUS_PENDING   = 'pending';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DITOLAK   = 'ditolak';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_DISETUJUI,
        self::STATUS_DITOLAK,
    ];

    protected $table = 'ulasan';

    protected $fillable = [
        'konsultasi_id',
        'masyarakat_id',
        'advokat_id',
        'rating',
        'komentar',
        'status_moderasi',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    /**
     * Filter ulasan berdasarkan status moderasi valid.
     */
    public function scopeStatusModerasi(Builder $query, ?string $status): Builder
    {
        if ($status !== null && in_array($status, self::STATUSES, true)) {
            return $query->where('status_moderasi', $status);
        }

        return $query;
    }

    public function scopeDisetujui(Builder $query): Builder
    {
        return $query->where('status_moderasi', self::STATUS_DISETUJUI);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status_moderasi', self::STATUS_PENDING);
    }

    public function scopeDitolak(Builder $query): Builder
    {
        return $query->where('status_moderasi', self::STATUS_DITOLAK);
    }

    public function isDisetujui(): bool
    {
        return $this->status_moderasi === self::STATUS_DISETUJUI;
    }

    /**
     * Label status moderasi selaras dengan komponen UI badge-status.
     */
    public function labelStatusModerasi(): string
    {
        return match ($this->status_moderasi) {
            self::STATUS_PENDING   => 'Menunggu',
            self::STATUS_DISETUJUI => 'Disetujui',
            self::STATUS_DITOLAK   => 'Ditolak',
            default                => ucfirst((string) $this->status_moderasi),
        };
    }

    /**
     * Hitung ulang dan simpan rata-rata rating pada profil advokat terkait
     * hanya dari ulasan berstatus disetujui (FR-13).
     */
    public static function sinkronkanRatingAdvokat(int $advokatUserId): void
    {
        $rata = self::query()
            ->where('advokat_id', $advokatUserId)
            ->disetujui()
            ->avg('rating');

        ProfilAdvokat::where('user_id', $advokatUserId)->update([
            'rating_rata' => $rata !== null ? round((float) $rata, 2) : 0.00,
        ]);
    }

    public function konsultasi()
    {
        return $this->belongsTo(Konsultasi::class, 'konsultasi_id');
    }

    public function masyarakat()
    {
        return $this->belongsTo(User::class, 'masyarakat_id');
    }

    public function advokat()
    {
        return $this->belongsTo(User::class, 'advokat_id');
    }

    public function profilAdvokat()
    {
        return $this->belongsTo(ProfilAdvokat::class, 'advokat_id', 'user_id');
    }

    public function laporan()
    {
        return $this->hasMany(Laporan::class, 'target_id')
            ->where('target_tipe', Laporan::TARGET_ULASAN);
    }
}

