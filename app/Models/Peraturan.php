<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Peraturan extends Model
{
    use HasFactory;

    protected $table = 'peraturan';

    protected $fillable = [
        'bidang_hukum_id',
        'judul',
        'nomor_tahun',
        'ringkasan_awam',
        'file_pdf_path',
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
            $q->where('judul', 'like', '%' . $kataKunci . '%')
                ->orWhere('nomor_tahun', 'like', '%' . $kataKunci . '%')
                ->orWhere('ringkasan_awam', 'like', '%' . $kataKunci . '%');
        });
    }

    /**
     * Mengonversi model menjadi objek tampilan publik & dokumen PDF (LAW-16).
     */
    public function toPublikObject(): object
    {
        return (object) [
            'id' => $this->id,
            'judul' => $this->judul,
            'nomor_tahun' => $this->nomor_tahun,
            'ringkasan_awam' => $this->ringkasan_awam,
            'bidang_nama' => $this->bidangHukum?->nama ?? 'Umum',
            'file_pdf_path' => $this->file_pdf_path,
            'punya_pdf_upload' => $this->file_pdf_path && Storage::disk('public')->exists($this->file_pdf_path),
            'updated_at' => $this->updated_at,
        ];
    }
}
