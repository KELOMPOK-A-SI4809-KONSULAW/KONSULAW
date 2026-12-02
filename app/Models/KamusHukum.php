<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KamusHukum extends Model
{
    use HasFactory;

    protected $table = 'kamus_hukum';

    protected $fillable = [
        'bidang_hukum_id',
        'istilah',
        'arti_awam',
        'contoh',
        'dibuat_oleh',
    ];

    public function bidangHukum(): BelongsTo
    {
        return $this->belongsTo(BidangHukum::class, 'bidang_hukum_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function scopeCari(Builder $query, ?string $kataKunci): Builder
    {
        $kataKunci = trim((string) $kataKunci);
        if ($kataKunci === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($kataKunci) {
            $q->where('istilah', 'like', '%' . $kataKunci . '%')
                ->orWhere('arti_awam', 'like', '%' . $kataKunci . '%')
                ->orWhere('contoh', 'like', '%' . $kataKunci . '%');
        });
    }
}
