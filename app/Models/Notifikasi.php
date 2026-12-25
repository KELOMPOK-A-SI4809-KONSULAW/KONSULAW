<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    use HasFactory;

    public const TIPE_VERIFIKASI_DISETUJUI   = 'verifikasi_advokat_disetujui';
    public const TIPE_VERIFIKASI_DITOLAK     = 'verifikasi_advokat_ditolak';
    public const TIPE_LAPORAN_BARU           = 'laporan_baru';
    public const TIPE_LAPORAN_DITINDAKLANJUTI = 'laporan_ditindaklanjuti';

    protected $table = 'notifikasi';

    protected $fillable = [
        'user_id',
        'tipe',
        'judul',
        'isi',
        'tautan',
        'dibaca_pada',
    ];

    protected function casts(): array
    {
        return [
            'dibaca_pada' => 'datetime',
        ];
    }

    public function scopeBelumDibaca($query)
    {
        return $query->whereNull('dibaca_pada');
    }

    public function sudahDibaca(): bool
    {
        return $this->dibaca_pada !== null;
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

