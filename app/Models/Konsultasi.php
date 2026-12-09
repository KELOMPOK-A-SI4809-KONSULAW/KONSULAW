<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Konsultasi extends Model
{
    use HasFactory;

    public const STATUS_MENUNGGU_PEMBAYARAN = 'menunggu_pembayaran';
    public const STATUS_DIAJUKAN            = 'diajukan';
    public const STATUS_BERLANGSUNG         = 'berlangsung';
    public const STATUS_SELESAI             = 'selesai';
    public const STATUS_DITOLAK             = 'ditolak';
    public const STATUS_DIBATALKAN          = 'dibatalkan';

    public const STATUSES = [
        self::STATUS_MENUNGGU_PEMBAYARAN,
        self::STATUS_DIAJUKAN,
        self::STATUS_BERLANGSUNG,
        self::STATUS_SELESAI,
        self::STATUS_DITOLAK,
        self::STATUS_DIBATALKAN,
    ];

    protected $table = 'konsultasi';

    protected $fillable = [
        'masyarakat_id',
        'advokat_id',
        'bidang_id',
        'jenis_layanan',
        'tarif',
        'judul',
        'kronologi',
        'pertanyaan_hukum',
        'lampiran',
        'status',
        'alasan_penolakan',
        'diterima_at',
        'selesai_at',
        'dibatalkan_at',
        'batas_bayar',
    ];

    protected function casts(): array
    {
        return [
            'tarif'         => 'integer',
            'lampiran'      => 'array',
            'diterima_at'   => 'datetime',
            'selesai_at'    => 'datetime',
            'dibatalkan_at' => 'datetime',
            'batas_bayar'   => 'datetime',
        ];
    }

    /**
     * Apakah sesi chat konsultasi sedang aktif dan bisa saling berkirim pesan?
     * Aturan tunggal README B2.5: Hanya saat status 'berlangsung'.
     */
    public function chatTerbuka(): bool
    {
        return $this->status === 'berlangsung';
    }

    /**
     * Apakah riwayat percakapan konsultasi dapat diakses / dibaca?
     */
    public function chatBisaDibaca(): bool
    {
        return in_array($this->status, ['berlangsung', 'selesai']);
    }

    public function pembayaran()
    {
        return $this->hasOne(Pembayaran::class, 'konsultasi_id')->latestOfMany();
    }

    public function pembayarans()
    {
        return $this->hasMany(Pembayaran::class, 'konsultasi_id');
    }

    public function masyarakat()
    {
        return $this->belongsTo(User::class, 'masyarakat_id');
    }

    public function advokat()
    {
        return $this->belongsTo(User::class, 'advokat_id');
    }

    public function bidangHukum()
    {
        return $this->belongsTo(BidangHukum::class, 'bidang_id');
    }

    public function pesan()
    {
        return $this->hasMany(PesanKonsultasi::class, 'konsultasi_id');
    }

    public function ulasan()
    {
        return $this->hasOne(Ulasan::class, 'konsultasi_id');
    }
}

