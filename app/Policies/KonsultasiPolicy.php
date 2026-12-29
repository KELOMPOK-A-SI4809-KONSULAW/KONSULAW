<?php

namespace App\Policies;

use App\Models\Konsultasi;
use App\Models\User;

class KonsultasiPolicy
{
    public function view(User $user, Konsultasi $konsultasi): bool
    {
        if (! $this->isAktif($user)) {
            return false;
        }

        return $this->isMasyarakatPemilik($user, $konsultasi)
            || $this->isAdvokatPemilik($user, $konsultasi)
            || $user->role === 'admin';
    }

    public function bayar(User $user, Konsultasi $konsultasi): bool
    {
        return $this->isAktif($user)
            && $this->isMasyarakatPemilik($user, $konsultasi)
            && $konsultasi->jenis_layanan === 'reguler';
    }

    public function batal(User $user, Konsultasi $konsultasi): bool
    {
        return $this->isAktif($user)
            && $this->isMasyarakatPemilik($user, $konsultasi);
    }

    public function terima(User $user, Konsultasi $konsultasi): bool
    {
        return $this->isAktif($user)
            && $this->isAdvokatPemilik($user, $konsultasi);
    }

    public function tolak(User $user, Konsultasi $konsultasi): bool
    {
        return $this->isAktif($user)
            && $this->isAdvokatPemilik($user, $konsultasi);
    }

    public function selesai(User $user, Konsultasi $konsultasi): bool
    {
        return $this->isAktif($user)
            && $this->isAdvokatPemilik($user, $konsultasi);
    }

    public function chat(User $user, Konsultasi $konsultasi): bool
    {
        return $this->isAktif($user)
            && ($this->isMasyarakatPemilik($user, $konsultasi)
                || $this->isAdvokatPemilik($user, $konsultasi));
    }

    public function ulasan(User $user, Konsultasi $konsultasi): bool
    {
        return $this->isAktif($user)
            && $this->isMasyarakatPemilik($user, $konsultasi);
    }

    private function isAktif(User $user): bool
    {
        return $user->status_akun === 'aktif';
    }

    private function isMasyarakatPemilik(User $user, Konsultasi $konsultasi): bool
    {
        return $user->role === 'masyarakat'
            && (int) $user->id === (int) $konsultasi->masyarakat_id;
    }

    private function isAdvokatPemilik(User $user, Konsultasi $konsultasi): bool
    {
        return $user->role === 'advokat'
            && (int) $user->id === (int) $konsultasi->advokat_id;
    }
}
