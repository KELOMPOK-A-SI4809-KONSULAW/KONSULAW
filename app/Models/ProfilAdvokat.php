<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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

    protected static function booted(): void
    {
        static::saving(function (self $profil): void {
            if ($profil->isDirty('tersedia') && ! $profil->isDirty('ketersediaan')) {
                $profil->ketersediaan = (bool) $profil->tersedia;
            } elseif ($profil->isDirty('ketersediaan') && ! $profil->isDirty('tersedia')) {
                $profil->tersedia = (bool) $profil->ketersediaan;
            } elseif ($profil->tersedia === null && $profil->ketersediaan !== null) {
                $profil->tersedia = (bool) $profil->ketersediaan;
            } elseif ($profil->ketersediaan === null && $profil->tersedia !== null) {
                $profil->ketersediaan = (bool) $profil->tersedia;
            }
        });
    }

    /**
     * Hitung persentase kelengkapan profil (0-100).
     * Bobot: 4 komponen @ 25%
     */
    public function persentaseKelengkapan(): int
    {
        $skor = 0;

        // 1. Informasi pribadi: nama, no_hp, wilayah_id
        $user = $this->user;
        $namaOk   = !empty($user?->nama ?? $user?->name);
        $hpOk     = !empty($user?->no_hp);
        $wilayahOk = !empty($user?->wilayah_id);
        if ($namaOk && $hpOk && $wilayahOk) {
            $skor += 25;
        }

        // 2. Data profesional: no_kta, no_bas, pengalaman (atau tahun_mulai_praktik)
        $ktaOk  = !empty($this->no_kta);
        $basOk  = !empty($this->no_bas);
        $pengOk = !empty($this->pengalaman) || !empty($this->tahun_mulai_praktik);
        if ($ktaOk && $basOk && $pengOk) {
            $skor += 25;
        }

        // 3. Bidang & wilayah: minimal 1 bidang dan 1 wilayah
        $hasBidang  = $this->bidangHukum()->exists();
        $hasWilayah = $this->wilayahPraktik()->exists();
        if ($hasBidang && $hasWilayah) {
            $skor += 25;
        }

        // 4. Dokumen: ketiga dokumen (KTA, BAS, Ijazah) sudah diunggah
        $jenisDokumen = $this->dokumen()->pluck('jenis')->toArray();
        $docsOk = in_array('KTA', $jenisDokumen)
               && in_array('BAS', $jenisDokumen)
               && in_array('Ijazah', $jenisDokumen);
        if ($docsOk) {
            $skor += 25;
        }

        return $skor;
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

    public function scopeTerverifikasi($query)
    {
        return $query
            ->where('status_verifikasi', self::STATUS_TERVERIFIKASI)
            ->whereHas('user', fn ($userQuery) => $userQuery->where('status_akun', 'aktif'));
    }

    public function scopeTersedia($query)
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
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke Admin yang memverifikasi
     */
    public function diverifikasiOleh()
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    /**
     * Relasi ke Dokumen Advokat
     */
    public function dokumen()
    {
        return $this->hasMany(DokumenAdvokat::class, 'profil_advokat_id');
    }

    /**
     * Relasi Many-to-Many ke Wilayah Praktik
     */
    public function wilayahPraktik()
    {
        return $this->belongsToMany(Wilayah::class, 'advokat_wilayah', 'profil_advokat_id', 'wilayah_id')
                    ->withTimestamps();
    }

    /**
     * Relasi Many-to-Many ke Bidang Hukum
     */
    public function bidangHukum()
    {
        return $this->belongsToMany(BidangHukum::class, 'advokat_bidang', 'profil_advokat_id', 'bidang_id')
                    ->withTimestamps();
    }

    /**
     * Relasi ke Ulasan Klien
     */
    public function ulasan()
    {
        return $this->hasMany(Ulasan::class, 'advokat_id', 'user_id');
    }

    /**
     * Relasi ke Ulasan Klien yang telah lolos moderasi ('disetujui')
     */
    public function ulasanDisetujui()
    {
        return $this->hasMany(Ulasan::class, 'advokat_id', 'user_id')
                    ->where('status_moderasi', 'disetujui');
    }
}

