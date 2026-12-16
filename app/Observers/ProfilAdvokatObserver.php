<?php

namespace App\Observers;

use App\Models\ProfilAdvokat;
use App\Services\ProfilAdvokatService;

class ProfilAdvokatObserver
{
    public function __construct(
        private readonly ProfilAdvokatService $profilAdvokatService
    ) {}

    public function saving(ProfilAdvokat $profil): void
    {
        $this->profilAdvokatService->sinkronkanKetersediaan($profil);
    }
}
