<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    use HasFactory;

    protected $table = 'pembayaran';

    protected $fillable = [
        'konsultasi_id',
        'order_id',
        'jumlah',
        'gross_amount',
        'status',
        'metode',
        'snap_token',
        'transaction_id',
        'dibayar_pada',
        'payload_notifikasi',
        'payment_type',
        'fraud_status',
        'raw_notification',
        'paid_at',
        'expired_at',
    ];

    protected function casts(): array
    {
        return [
            'jumlah'       => 'decimal:2',
            'dibayar_pada' => 'datetime',
            'gross_amount' => 'integer',
            'raw_notification' => 'array',
            'paid_at' => 'datetime',
            'expired_at' => 'datetime',
        ];
    }

    public function konsultasi()
    {
        return $this->belongsTo(Konsultasi::class, 'konsultasi_id');
    }
}
