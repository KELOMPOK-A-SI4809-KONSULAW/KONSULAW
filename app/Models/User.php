<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'wilayah_id',
        'nama',
        'name',
        'nik',
        'email',
        'password',
        'no_hp',
        'alamat',
        'role',
        'foto_profil',
        'status_akun',
        'status_ekonomi',
    ];

    /**
     * Relasi ke tabel wilayah
     */
    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'wilayah_id');
    }

    /**
     * Relasi ke Profil Advokat (jika user adalah advokat)
     */
    public function profilAdvokat(): HasOne
    {
        return $this->hasOne(ProfilAdvokat::class, 'user_id');
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'user_id');
    }

    public function verifikasiEkonomi(): HasMany
    {
        return $this->hasMany(VerifikasiEkonomi::class, 'user_id');
    }

    public function konsultasiMasyarakat(): HasMany
    {
        return $this->hasMany(Konsultasi::class, 'masyarakat_id');
    }

    public function konsultasiAdvokat(): HasMany
    {
        return $this->hasMany(Konsultasi::class, 'advokat_id');
    }

    /**
     * Status ekonomi efektif sesuai erd.md & skenario_alur.md:
     * Mengutamakan record verifikasi_ekonomi terbaru berstatus final (pro_bono / reguler),
     * atau fallback ke users.status_ekonomi bila belum ada record final.
     */
    public function statusEkonomiEfektif(): string
    {
        $finalRecord = $this->verifikasiEkonomi()
            ->whereIn('status', ['pro_bono', 'reguler'])
            ->latest('id')
            ->first();

        if ($finalRecord) {
            return $finalRecord->status;
        }

        return $this->status_ekonomi ?: 'reguler';
    }
}
