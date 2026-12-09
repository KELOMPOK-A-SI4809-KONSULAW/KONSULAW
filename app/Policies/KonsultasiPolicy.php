<?php

namespace App\Policies;

use App\Models\Konsultasi;
use App\Models\User;

class KonsultasiPolicy
{
    public function view(User $user, Konsultasi $konsultasi): bool
    {
        return $user->id === $konsultasi->masyarakat_id
            || $user->id === $konsultasi->advokat_id
            || $user->role === 'admin';
    }

    public function bayar(User $user, Konsultasi $konsultasi): bool
    {
        return $user->role === 'masyarakat'
            && $user->id === $konsultasi->masyarakat_id
            && $konsultasi->jenis_layanan === 'reguler';
    }

    public function batal(User $user, Konsultasi $konsultasi): bool
    {
        return $user->id === $konsultasi->masyarakat_id;
    }

    public function terima(User $user, Konsultasi $konsultasi): bool
    {
        return $user->id === $konsultasi->advokat_id;
    }

    public function tolak(User $user, Konsultasi $konsultasi): bool
    {
        return $user->id === $konsultasi->advokat_id;
    }

    public function selesai(User $user, Konsultasi $konsultasi): bool
    {
        return $user->id === $konsultasi->advokat_id;
    }

    public function chat(User $user, Konsultasi $konsultasi): bool
    {
        return $user->id === $konsultasi->masyarakat_id
            || $user->id === $konsultasi->advokat_id;
    }

    public function ulasan(User $user, Konsultasi $konsultasi): bool
    {
        return $user->id === $konsultasi->masyarakat_id;
    }
}
